<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Services\MidtransService;
use Carbon\Carbon;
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

        try {
            $order = DB::transaction(function () use ($user, $cart, $validated, $midtrans) {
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

                $total = 0;
                foreach ($cart as $productId => $qty) {
                    $product = Product::find($productId);
                    if (! $product) {
                        continue;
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
                }

                $order->update(['total' => $total]);
                $order->load('user');

                $payment = $midtrans->charge($order, $validated['payment_method']);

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

                return $order;
            });

            $request->session()->forget('cart');

            return redirect()
                ->route('orders.show', ['order' => $order->id])
                ->with('success', 'Pesanan berhasil dibuat. Silakan selesaikan pembayaran.');
        } catch (\Throwable $e) {
            Log::error('Checkout Midtrans error', [
                'user_id' => $user->id ?? null,
                'method' => $validated['payment_method'] ?? null,
                'error' => $e->getMessage(),
            ]);

            return redirect()
                ->back()
                ->withInput()
                ->withErrors('Gagal memproses pembayaran Midtrans: ' . $e->getMessage());
        }
    }
}
