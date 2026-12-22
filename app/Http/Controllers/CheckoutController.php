<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\ProductVariant;
use App\Models\ShippingZone;
use App\Services\MidtransService;
use App\Services\ShippingService;
use Carbon\Carbon;
use Database\Seeders\ShippingZoneSeeder;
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
        $request->session()->forget('cart');
        $cart = $request->session()->get('cart_v2', []);
        if (empty($cart)) {
            return redirect()->route('cart.index')->withErrors('Cart is empty');
        }

        if (ShippingZone::count() === 0) {
            (new ShippingZoneSeeder())->run();
        }

        $items = [];
        $total = 0;
        foreach ($cart as $variantId => $qty) {
            $variant = ProductVariant::with('product')->find($variantId);
            if (! $variant || ! $variant->is_active || ! $variant->product) {
                continue;
            }
            $qty = (int) $qty;
            $unitPrice = (int) $variant->price;
            $items[] = [
                'variant' => $variant,
                'product' => $variant->product,
                'qty' => $qty,
                'unit_price' => $unitPrice,
            ];
            $total += $unitPrice * $qty;
        }

        if (empty($items)) {
            return redirect()->route('cart.index')->withErrors('Cart is empty');
        }

        $provinces = config('shipping.provinces', []);
        $shippingZones = ShippingZone::where('is_active', true)->get();
        $divisor = max(1, (int) config('shipping.volumetric_divisor', 6000));

        return view('checkout.create', compact('items', 'total', 'provinces', 'shippingZones', 'divisor'));
    }

    public function store(Request $request, MidtransService $midtrans, ShippingService $shippingService)
    {
        $request->session()->forget('cart');

        $user = $request->user();
        $cart = $request->session()->get('cart_v2', []);
        if (empty($cart)) {
            return redirect()->route('cart.index')->withErrors('Cart is empty');
        }

        $validated = $request->validate([
            'recipient_name' => 'required|string|max:255',
            'shipping_province' => ['required', 'string', Rule::in(config('shipping.provinces', []))],
            'shipping_city' => 'required|string|max:100',
            'address' => 'required|string',
            'phone' => 'nullable|string|max:50',
            'payment_method' => ['required', 'string', Rule::in(MidtransService::SUPPORTED_METHODS)],
        ], [
            'shipping_province.required' => 'Silakan pilih provinsi tujuan pengiriman.',
            'shipping_province.in' => 'Provinsi tujuan tidak valid.',
            'shipping_city.required' => 'Silakan isi kota/kabupaten tujuan pengiriman.',
            'payment_method.required' => 'Silakan pilih metode pembayaran terlebih dahulu.',
            'payment_method.in' => 'Metode pembayaran yang dipilih tidak valid.',
        ]);

        // Fase 1: Buat Order & OrderItem, validasi dan kurangi stok varian, hitung ongkir JNE di server, lalu commit.
        try {
            $order = DB::transaction(function () use ($user, $cart, $validated, $shippingService) {
                $order = Order::create([
                    'user_id' => $user->id,
                    'number' => Str::upper(Str::random(10)),
                    'subtotal' => 0,
                    'total' => 0,
                    'status' => 'pending',
                    'payment_method' => $validated['payment_method'],
                    'payment_status' => 'pending',
                    'recipient_name' => $validated['recipient_name'],
                    'address' => $validated['address'],
                    'phone' => $validated['phone'] ?? null,
                    'shipping_province' => $validated['shipping_province'],
                    'shipping_city' => $validated['shipping_city'],
                ]);

                ksort($cart, SORT_NUMERIC);

                $subtotal = 0;
                $shippingItems = [];
                foreach ($cart as $variantId => $qty) {
                    $qty = (int) $qty;
                    $variant = ProductVariant::with('product')
                        ->whereKey($variantId)
                        ->lockForUpdate()
                        ->first();

                    if (! $variant || ! $variant->is_active || ! $variant->product) {
                        throw new DomainException('Varian produk dalam keranjang tidak ditemukan atau tidak aktif.');
                    }

                    if ($qty <= 0 || $qty > 99 || (int) $variant->stock < $qty) {
                        throw new DomainException(
                            'Stok "' . $variant->product->name . ' - ' . $variant->name . '" tidak mencukupi (tersedia: ' . (int) $variant->stock . ').'
                        );
                    }

                    $unitPrice = (int) $variant->price;
                    $subtotal += $unitPrice * $qty;

                    OrderItem::create([
                        'order_id' => $order->id,
                        'product_id' => $variant->product_id,
                        'variant_id' => $variant->id,
                        'product_name' => $variant->product->name,
                        'variant_name' => $variant->name,
                        'unit_price' => $unitPrice,
                        'quantity' => $qty,
                        'price' => $unitPrice,
                    ]);

                    $variant->decrement('stock', $qty);
                    $shippingItems[] = ['variant' => $variant, 'qty' => $qty];
                }

                $shipping = $shippingService->calculate(
                    $shippingItems,
                    $validated['shipping_province'],
                    $validated['shipping_city']
                );

                $order->update([
                    'subtotal' => $subtotal,
                    'shipping_zone_id' => $shipping['zone']->id,
                    'shipping_courier' => $shipping['courier'],
                    'shipping_service' => $shipping['service'],
                    'shipping_weight_g' => $shipping['actual_weight_g'],
                    'shipping_volumetric_g' => $shipping['volumetric_weight_g'],
                    'shipping_chargeable_kg' => $shipping['chargeable_kg'],
                    'shipping_cost' => $shipping['shipping_cost'],
                    'total' => $subtotal + $shipping['shipping_cost'],
                ]);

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
            $order->load(['user', 'items']);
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

            $request->session()->forget('cart_v2');

            return redirect()
                ->route('orders.show', ['order' => $order->id])
                ->with('success', 'Pesanan berhasil dibuat. Silakan selesaikan pembayaran.');
        } catch (\Throwable $e) {
            // Jika charge gagal, tandai order sebagai failed dan kembalikan stok ke varian.
            DB::transaction(function () use ($order) {
                $lockedOrder = Order::whereKey($order->id)->lockForUpdate()->first();
                if ($lockedOrder && $lockedOrder->payment_status === 'pending') {
                    $lockedOrder->update(['payment_status' => 'failed']);
                    $lockedOrder->loadMissing('items');
                    foreach ($lockedOrder->items as $item) {
                        $variant = $item->variant_id
                            ? ProductVariant::whereKey($item->variant_id)->lockForUpdate()->first()
                            : ProductVariant::where('product_id', $item->product_id)
                                ->where('name', 'Standar')
                                ->lockForUpdate()
                                ->first();

                        if ($variant) {
                            $variant->increment('stock', (int) $item->quantity);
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
