<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Services\MidtransService;
use Carbon\Carbon;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CheckoutController extends Controller
{
    public function create(Request $request)
    {
        $cart = $request->session()->get('cart', []);
        if (empty($cart)) {
            return redirect()->route('cart.index')->withErrors('Cart is empty');
        }

        $items = [];
        $total = 0;
        foreach ($cart as $productId => $qty) {
            $product = Product::find($productId);
            if (! $product) {
                continue;
            }
            $items[] = ['product' => $product, 'qty' => $qty];
            $total += ($product->price ?? 0) * $qty;
        }

        return view('checkout.create', compact('items', 'total'));
    }

    public function store(Request $request, MidtransService $midtrans)
    {
        $user = $request->user();
        $cart = $request->session()->get('cart', []);
        if (empty($cart)) {
            return redirect()->route('cart.index')->withErrors('Cart is empty');
        }

        $validated = $request->validate([
            'recipient_name' => 'required|string|max:255',
            'address' => 'required|string',
            'phone' => 'nullable|string|max:50',
            'payment_method' => ['required', 'string', Rule::in(MidtransService::SUPPORTED_METHODS)],
        ], [
            'payment_method.required' => 'Silakan pilih metode pembayaran terlebih dahulu.',
            'payment_method.in' => 'Metode pembayaran yang dipilih tidak valid.',
        ]);

        // Fase 1: Buat Order & OrderItem, validasi dan kurangi stok, lalu commit.
        try {
            $order = DB::transaction(function () use ($user, $cart, $validated) {
                $order = Order::create([
                    'user_id' => $user->id,
                    'number' => Str::upper(Str::random(10)),
                    'total' => 0,
                    'status' => 'pending',
                    'payment_method' => $validated['payment_method'],
                    'payment_status' => 'pending',
                    'recipient_name' => $validated['recipient_name'],
                    'address' => $validated['address'],
                    'phone' => $validated['phone'] ?? null,
                ]);

                ksort($cart, SORT_NUMERIC);

                $total = 0;
                foreach ($cart as $productId => $qty) {
                    $qty = (int) $qty;
                    $product = Product::whereKey($productId)->lockForUpdate()->first();
                    if (! $product) {
                        throw new DomainException('Produk dalam keranjang tidak ditemukan.');
                    }
                    if ($qty <= 0 || (int) $product->stock < $qty) {
                        throw new DomainException(
                            'Stok produk "' . $product->name . '" tidak mencukupi (tersedia: ' . (int) $product->stock . ').'
                        );
                    }

                    $price = $product->price ?? 0;
                    $subtotal = $price * $qty;
                    $total += $subtotal;

                    OrderItem::create([
                        'order_id' => $order->id,
                        'product_id' => $product->id,
                        'quantity' => $qty,
                        'price' => $price,
                    ]);

                    $product->decrement('stock', $qty);
                }

                $order->update(['total' => $total]);

                return $order;
            });
        } catch (DomainException $e) {
            return redirect()
                ->back()
                ->withInput()
                ->withErrors($e->getMessage());
        }

        // Fase 2: Panggil Midtrans Core API di luar transaksi DB.
        try {
            $order->load('user');
            $payment = $midtrans->charge($order, $validated['payment_method']);

            // Fase 3: Simpan hasil charge ke Order & buat record Payment dalam transaksi kedua.
            DB::transaction(function () use ($order, $payment, $validated) {
                $expiresAt = ! empty($payment['expiry_time'])
                    ? Carbon::parse($payment['expiry_time'])
                    : null;

                $order->update([
                    'payment_reference' => $payment['payment_reference'] ?? null,
                    'qris_url' => $payment['qris_url'] ?: ($payment['qr_string'] ?? null),
                    'va_number' => $payment['va_number'] ?? null,
                    'biller_code' => $payment['biller_code'] ?? null,
                    'expires_at' => $expiresAt,
                ]);

                Payment::create([
                    'order_id' => $order->id,
                    'order_code' => $order->number,
                    'midtrans_order_id' => $payment['payment_reference'] ?? ('KAEGGIE-' . $order->id . '-' . time()),
                    'transaction_id' => $payment['transaction_id'] ?? null,
                    'payment_method' => $validated['payment_method'],
                    'payment_type' => $payment['payment_type'] ?? null,
                    'gross_amount' => (int) round($order->total),
                    'status' => 'pending',
                    'expired_at' => $expiresAt,
                    'raw_response' => $payment['raw_response'] ?? null,
                ]);
            });

            $request->session()->forget('cart');

            return redirect()
                ->route('orders.show', ['order' => $order->id])
                ->with('success', 'Pesanan berhasil dibuat. Silakan selesaikan pembayaran.');
        } catch (\Throwable $e) {
            // Jika charge gagal, tandai order sebagai failed dan kembalikan stok.
            DB::transaction(function () use ($order) {
                $lockedOrder = Order::whereKey($order->id)->lockForUpdate()->first();
                if ($lockedOrder && $lockedOrder->payment_status === 'pending') {
                    $lockedOrder->update(['payment_status' => 'failed']);
                    $lockedOrder->loadMissing('items');
                    foreach ($lockedOrder->items as $item) {
                        $product = Product::whereKey($item->product_id)->lockForUpdate()->first();
                        if ($product) {
                            $product->increment('stock', (int) $item->quantity);
                        }
                    }
                }
            });

            Log::error('Checkout Midtrans error', [
                'user_id' => $user->id ?? null,
                'order_id' => $order->id,
                'method' => $validated['payment_method'] ?? null,
                'exception' => get_class($e),
                'error' => $e->getMessage(),
                'trace' => Str::limit($e->getTraceAsString(), 1000),
            ]);

            return redirect()
                ->back()
                ->withInput()
                ->withErrors('Pembayaran gagal diproses. Silakan coba lagi atau pilih metode lain.');
        }
    }
}
