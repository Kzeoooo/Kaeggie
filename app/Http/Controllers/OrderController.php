<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Payment;
use App\Models\Rating;
use App\Services\MidtransService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $orders = Order::with('items')
            ->where('user_id', $request->user()->id)
            ->latest()
            ->paginate(12);

        $ratedProductIds = Rating::where('user_id', $request->user()->id)
            ->pluck('product_id')
            ->all();

        return view('orders.index', compact('orders', 'ratedProductIds'));
    }

    public function show(Request $request, Order $order)
    {
        if ($order->user_id !== $request->user()->id) {
            abort(403);
        }

        $order->load('items.product');

        $userRatings = Rating::where('user_id', $request->user()->id)
            ->whereIn('product_id', $order->items->pluck('product_id'))
            ->get()
            ->keyBy('product_id');

        return view('orders.show', compact('order', 'userRatings'));
    }

    public function tradeInImage(Request $request, Order $order)
    {
        $user = $request->user();
        if ($order->user_id !== $user->id && $user->role !== 'admin') {
            abort(403);
        }

        $path = $order->trade_in_image_path;
        if (! $path) {
            abort(404);
        }

        $clean = ltrim(str_replace('\\', '/', $path), '/');
        if (str_contains($clean, '..')) {
            abort(404);
        }

        if (Storage::disk('local')->exists($clean)) {
            return response()->file(Storage::disk('local')->path($clean));
        }

        // Legacy fallback if file has not been migrated from public disk yet.
        if (Storage::disk('public')->exists($clean)) {
            return response()->file(Storage::disk('public')->path($clean));
        }

        abort(404);
    }

    public function paymentStatus(Request $request, Order $order, MidtransService $midtrans): JsonResponse
    {
        $user = $request->user();
        if ($order->user_id !== $user->id && $user->role !== 'admin') {
            abort(403);
        }

        if (($order->payment_status ?? 'pending') === 'pending' && ! empty($order->payment_reference)) {
            $cacheKey = 'midtrans_status_sync:' . $order->id;
            if (Cache::add($cacheKey, true, now()->addSeconds(3))) {
                try {
                    $statusPayload = $midtrans->checkTransactionStatus($order->payment_reference);
                    $order = $midtrans->syncOrderPaymentStatus($order, $statusPayload);
                } catch (\Throwable $e) {
                    Log::warning('Midtrans active status sync failed', [
                        'order_id' => $order->id,
                        'payment_reference' => $order->payment_reference,
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }

        return response()->json([
            'payment_status' => $order->payment_status ?? 'pending',
            'paid_at' => $order->paid_at?->toIso8601String(),
        ]);
    }

    public function changePaymentMethod(Request $request, Order $order, MidtransService $midtrans)
    {
        if ($order->user_id !== $request->user()->id) {
            abort(403);
        }

        $lock = Cache::lock('change-method:' . $order->id, 15);
        if (! $lock->get()) {
            return redirect()
                ->route('orders.show', $order)
                ->withErrors('Permintaan sedang diproses.');
        }

        try {
            if (($order->payment_status ?? 'pending') !== 'pending') {
                return redirect()
                    ->route('orders.show', $order)
                    ->withErrors('Metode pembayaran hanya dapat diubah saat pesanan masih menunggu pembayaran.');
            }

            if ($order->expires_at && $order->expires_at->isPast()) {
                return redirect()
                    ->route('orders.show', $order)
                    ->withErrors('Batas waktu pembayaran untuk pesanan ini sudah berakhir. Silakan buat pesanan baru.');
            }

            $validated = $request->validate([
                'payment_method' => ['required', 'string', Rule::in(MidtransService::SUPPORTED_METHODS)],
            ], [
                'payment_method.required' => 'Silakan pilih metode pembayaran baru.',
                'payment_method.in' => 'Metode pembayaran yang dipilih tidak valid.',
            ]);

            $newMethod = $validated['payment_method'];
            if ($newMethod === $order->payment_method) {
                return redirect()
                    ->route('orders.show', $order)
                    ->with('status', 'Anda sudah menggunakan metode pembayaran tersebut.');
            }

            try {
                $order->load('user');
                $payment = $midtrans->charge($order, $newMethod);
            } catch (\Throwable $e) {
                Log::error('Change payment method Midtrans error', [
                    'order_id' => $order->id,
                    'new_method' => $newMethod,
                    'exception' => get_class($e),
                    'error' => $e->getMessage(),
                    'trace' => Str::limit($e->getTraceAsString(), 1000),
                ]);

                return redirect()
                    ->route('orders.show', $order)
                    ->withErrors('Gagal mengubah metode pembayaran. Silakan coba lagi atau pilih metode lain.');
            }

            try {
                $result = DB::transaction(function () use ($order, $payment, $newMethod) {
                    $lockedOrder = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

                    if (($lockedOrder->payment_status ?? 'pending') !== 'pending') {
                        return ['changed' => false, 'previous' => null];
                    }

                    $previous = $lockedOrder->payment_reference;

                    $lockedOrder->payments()
                        ->where('status', 'pending')
                        ->update(['status' => 'cancelled']);

                    $expiresAt = ! empty($payment['expiry_time'])
                        ? Carbon::parse($payment['expiry_time'])
                        : null;

                    $lockedOrder->update([
                        'payment_method' => $newMethod,
                        'payment_reference' => $payment['payment_reference'] ?? null,
                        'qris_url' => $payment['qris_url'] ?: ($payment['qr_string'] ?? null),
                        'va_number' => $payment['va_number'] ?? null,
                        'biller_code' => $payment['biller_code'] ?? null,
                        'expires_at' => $expiresAt,
                    ]);

                    Payment::create([
                        'order_id' => $lockedOrder->id,
                        'order_code' => $lockedOrder->number,
                        'midtrans_order_id' => $payment['payment_reference'] ?? ('KAEGGIE-' . $lockedOrder->id . '-' . time() . '-' . Str::lower(Str::random(6))),
                        'transaction_id' => $payment['transaction_id'] ?? null,
                        'payment_method' => $newMethod,
                        'payment_type' => $payment['payment_type'] ?? null,
                        'gross_amount' => (int) round($lockedOrder->total),
                        'status' => 'pending',
                        'expired_at' => $expiresAt,
                        'raw_response' => $payment['raw_response'] ?? null,
                    ]);

                    return ['changed' => true, 'previous' => $previous];
                });
            } catch (\Throwable $dbException) {
                if (! empty($payment['payment_reference'])) {
                    try {
                        $midtrans->cancelTransaction($payment['payment_reference']);
                    } catch (\Throwable $cancelNewException) {
                        Log::warning('Failed to cancel newly created Midtrans transaction after DB transaction failure', [
                            'order_id' => $order->id,
                            'new_reference' => $payment['payment_reference'],
                            'error' => $cancelNewException->getMessage(),
                        ]);
                    }
                }

                Log::critical('Change payment method DB transaction failed after Midtrans charge', [
                    'order_id' => $order->id,
                    'new_reference' => $payment['payment_reference'] ?? null,
                    'exception' => get_class($dbException),
                ]);

                return redirect()
                    ->route('orders.show', $order)
                    ->withErrors('Gagal mengubah metode pembayaran. Silakan coba lagi.');
            }

            if (! $result['changed']) {
                if (! empty($payment['payment_reference'])) {
                    try {
                        $midtrans->cancelTransaction($payment['payment_reference']);
                    } catch (\Throwable $cancelNewException) {
                        Log::warning('Failed to cancel newly created Midtrans transaction after order ceased pending', [
                            'order_id' => $order->id,
                            'new_reference' => $payment['payment_reference'],
                            'error' => $cancelNewException->getMessage(),
                        ]);
                    }
                }

                return redirect()
                    ->route('orders.show', $order)
                    ->withErrors('Pesanan sudah tidak menunggu pembayaran.');
            }

            if (! empty($result['previous'])) {
                try {
                    $midtrans->cancelTransaction($result['previous']);
                } catch (\Throwable $cancelException) {
                    Log::warning('Failed to cancel previous Midtrans transaction on payment method change', [
                        'order_id' => $order->id,
                        'previous_reference' => $result['previous'],
                        'error' => $cancelException->getMessage(),
                    ]);
                }
            }

            Cache::forget('midtrans_status_sync:' . $order->id);

            return redirect()
                ->route('orders.show', $order)
                ->with('success', 'Metode pembayaran berhasil diubah. Silakan selesaikan pembayaran.');
        } finally {
            $lock->release();
        }
    }
}
