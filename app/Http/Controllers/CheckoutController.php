<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\ProductVariant;
use App\Models\PromoEvent;
use App\Services\BiteshipService;
use App\Services\CartSummary;
use App\Services\MidtransService;
use App\Services\PromoService;
use Carbon\Carbon;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CheckoutController extends Controller
{
    public function create(Request $request, CartSummary $cartSummary, BiteshipService $biteship, PromoService $promoService)
    {
        $request->session()->forget('cart');
        $summary = $cartSummary->fromSession($request);

        if (empty($summary['items'])) {
            return redirect()->route('cart.index')->withErrors('Cart is empty');
        }

        $items = $summary['items'];
        $total = $summary['subtotal'];
        $removedItems = $summary['removed'];
        $biteshipConfigured = $biteship->isConfigured();
        $promoEvents = $promoService->serializeForCheckout($items, $total);

        return view('checkout.create', compact('items', 'total', 'removedItems', 'biteshipConfigured', 'promoEvents'));
    }

    public function searchAreas(Request $request, BiteshipService $biteship)
    {
        $q = trim((string) $request->query('q', ''));
        if (mb_strlen($q) < 3) {
            return response()->json([
                'areas' => [],
                'message' => 'Ketik minimal 3 karakter kecamatan, kota, atau kode pos.',
            ]);
        }

        try {
            $areas = $biteship->searchAreas($q);

            return response()->json([
                'areas' => $areas,
            ]);
        } catch (DomainException $e) {
            return response()->json([
                'areas' => [],
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function biteshipRates(Request $request, BiteshipService $biteship, CartSummary $cartSummary)
    {
        $request->session()->forget('cart');
        $summary = $cartSummary->fromSession($request);

        if (empty($summary['items'])) {
            return response()->json([
                'message' => 'Keranjang belanja kosong.',
            ], 422);
        }

        $validated = $request->validate([
            'area_id' => 'required|string|max:100',
        ], [
            'area_id.required' => 'Silakan pilih kecamatan/kode pos tujuan pengiriman.',
        ]);

        try {
            $rates = $biteship->jneRates($validated['area_id'], $summary['items']);
        } catch (DomainException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }

        if (empty($rates)) {
            return response()->json([
                'message' => 'Layanan pengiriman JNE tidak tersedia untuk tujuan ini.',
            ], 422);
        }

        return response()->json([
            'rates' => $rates,
            'subtotal' => $summary['subtotal'],
            'total_weight_g' => $summary['total_weight_g'],
        ]);
    }

    public function store(Request $request, MidtransService $midtrans, BiteshipService $biteship, CartSummary $cartSummary, PromoService $promoService)
    {
        $request->session()->forget('cart');

        $user = $request->user();
        $cart = $request->session()->get('cart_v2', []);
        if (empty($cart)) {
            return redirect()->route('cart.index')->withErrors('Cart is empty');
        }

        $validated = $request->validate([
            'recipient_name' => 'required|string|max:255',
            'destination_area_id' => 'required|string|max:100',
            'destination_area_name' => 'nullable|string|max:255',
            'destination_postal_code' => 'nullable|string|max:20',
            'shipping_service' => 'required|string|max:50',
            'address' => 'required|string',
            'phone' => 'nullable|string|max:50',
            'payment_method' => ['required', 'string', Rule::in(MidtransService::SUPPORTED_METHODS)],
            'promo_event_id' => 'nullable|integer|exists:promo_events,id',
            'trade_in_image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'motif_note' => 'nullable|string|max:500',
        ], [
            'destination_area_id.required' => 'Silakan pilih kecamatan/kode pos tujuan pengiriman.',
            'shipping_service.required' => 'Silakan pilih layanan pengiriman JNE.',
            'payment_method.required' => 'Silakan pilih metode pembayaran terlebih dahulu.',
            'payment_method.in' => 'Metode pembayaran yang dipilih tidak valid.',
            'trade_in_image.image' => 'File bukti trade-in harus berupa gambar.',
            'trade_in_image.mimes' => 'Format foto trade-in harus JPG, PNG, atau WebP.',
            'trade_in_image.max' => 'Ukuran foto trade-in maksimal 5 MB.',
        ]);

        // Validasi promo event yang dipilih (1 promo per pesanan).
        $selectedEvent = null;
        $tradeInImagePath = null;
        $cleanupTradeIn = function () use (&$tradeInImagePath): void {
            if ($tradeInImagePath) {
                Storage::disk('local')->delete($tradeInImagePath);
                $tradeInImagePath = null;
            }
        };

        if (! empty($validated['promo_event_id'])) {
            $selectedEvent = PromoEvent::with('prices')->find((int) $validated['promo_event_id']);
            if (! $selectedEvent || ! $selectedEvent->isCurrentlyActive()) {
                return redirect()->back()->withInput()->withErrors('Event promo yang dipilih sudah tidak aktif.');
            }

            if ($selectedEvent->type === PromoEvent::TYPE_PAY1GET3) {
                $totalCartQty = array_sum(array_map('intval', $cart));
                if ($totalCartQty < 3) {
                    return redirect()->back()->withInput()->withErrors([
                        'promo_event_id' => "Promo Pay 1 Get 3 membutuhkan minimal pembelian 3 pcs (saat ini {$totalCartQty} pcs).",
                    ]);
                }
            }

            if ($selectedEvent->type === PromoEvent::TYPE_TRADE_IN) {
                if (! $request->hasFile('trade_in_image')) {
                    return redirect()->back()->withInput()->withErrors([
                        'trade_in_image' => 'Foto bantal lama wajib diunggah untuk menggunakan promo Trade-In.',
                    ]);
                }
                $tradeInImagePath = $request->file('trade_in_image')->store('trade-ins', 'local');
            }
        }

        // Ambil ulang tarif dari Biteship di server sebelum membuat order/mengurangi stok.
        $summary = $cartSummary->fromSession($request);
        if (empty($summary['items'])) {
            $cleanupTradeIn();
            return redirect()->route('cart.index')->withErrors('Cart is empty');
        }

        try {
            $rates = $biteship->jneRates($validated['destination_area_id'], $summary['items']);
        } catch (DomainException $e) {
            $cleanupTradeIn();
            return redirect()->back()->withInput()->withErrors($e->getMessage());
        }

        $chosenService = strtolower(trim($validated['shipping_service']));
        $selectedRate = collect($rates)->first(
            fn (array $r) => strtolower($r['service_code']) === $chosenService
        );

        if (! $selectedRate) {
            $cleanupTradeIn();
            return redirect()
                ->back()
                ->withInput()
                ->withErrors('Layanan pengiriman yang dipilih tidak tersedia untuk tujuan ini.');
        }

        // Fase 1: Buat Order & OrderItem, validasi dan kurangi stok varian, simpan snapshot ongkir & promo server.
        try {
            $order = DB::transaction(function () use ($user, $cart, $validated, $selectedRate, $selectedEvent, $tradeInImagePath, $promoService) {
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
                    'destination_area_id' => $validated['destination_area_id'],
                    'destination_area_name' => $validated['destination_area_name'] ?? null,
                    'destination_postal_code' => $validated['destination_postal_code'] ?? null,
                ]);

                ksort($cart, SORT_NUMERIC);

                $subtotal = 0;
                $totalWeightG = 0;
                $calcItems = [];
                foreach ($cart as $variantId => $qty) {
                    $qty = (int) $qty;
                    $variant = ProductVariant::with(['product', 'sizePreset'])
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

                    $weightG = (int) ($variant->effective_pack_weight_g ?? 0);
                    if ($weightG <= 0) {
                        throw new DomainException('Maaf, salah satu produk belum memiliki data berat pengiriman yang lengkap.');
                    }

                    $unitPrice = (int) $variant->price;
                    $lineTotal = $unitPrice * $qty;
                    $subtotal += $lineTotal;
                    $totalWeightG += $weightG * $qty;

                    $calcItems[] = [
                        'variant' => $variant,
                        'qty' => $qty,
                        'unit_price' => $unitPrice,
                        'line_total' => $lineTotal,
                    ];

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
                }

                $promoResult = $promoService->calculate($calcItems, $selectedEvent, $subtotal);
                $discountAmount = (int) $promoResult['discount_amount'];
                $shippingCost = (int) $selectedRate['price'];
                $order->update([
                    'subtotal' => $subtotal,
                    'promo_event_id' => $selectedEvent?->id,
                    'promo_event_name' => $selectedEvent?->name,
                    'promo_event_type' => $selectedEvent?->type,
                    'discount_amount' => $discountAmount,
                    'trade_in_image_path' => $tradeInImagePath,
                    'trade_in_status' => $selectedEvent?->type === PromoEvent::TYPE_TRADE_IN ? 'pending' : null,
                    'motif_note' => $validated['motif_note'] ?? null,
                    'shipping_courier' => strtoupper($selectedRate['courier_name'] ?? 'JNE'),
                    'shipping_service' => strtoupper($selectedRate['service_code']),
                    'shipping_service_name' => $selectedRate['service_name'] ?? strtoupper($selectedRate['service_code']),
                    'shipping_etd' => $selectedRate['etd'] ?? null,
                    'shipping_weight_g' => $totalWeightG,
                    'shipping_chargeable_kg' => max(1, (int) ceil($totalWeightG / 1000)),
                    'shipping_cost' => $shippingCost,
                    'total' => max(0, $subtotal - $discountAmount) + $shippingCost,
                ]);

                return $order;
            });
        } catch (DomainException $e) {
            $cleanupTradeIn();
            return redirect()
                ->back()
                ->withInput()
                ->withErrors($e->getMessage());
        } catch (\Throwable $e) {
            $cleanupTradeIn();
            throw $e;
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
