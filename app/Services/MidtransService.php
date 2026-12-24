<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Payment;
use App\Models\ProductVariant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Midtrans\Config;
use Midtrans\CoreApi;
use Midtrans\Transaction;
use RuntimeException;

class MidtransService
{
    public const SUPPORTED_METHODS = [
        'qris',
        'bca_va',
        'bni_va',
        'bri_va',
        'mandiri_bill',
    ];

    public function __construct()
    {
        $serverKey = trim((string) config('services.midtrans.server_key', ''));

        Config::$serverKey = $serverKey;
        Config::$isProduction = (bool) config('services.midtrans.is_production', false);
        Config::$isSanitized = true;

        $caPath = base_path('vendor/midtrans/midtrans-php/data/cacert.pem');
        if (empty(ini_get('curl.cainfo')) && empty(ini_get('openssl.cafile')) && file_exists($caPath)) {
            Config::$curlOptions = [
                CURLOPT_HTTPHEADER => [],
                CURLOPT_CAINFO => $caPath,
            ];
        }
    }

    /**
     * Charge an order through Midtrans Core API.
     *
     * @return array<string, mixed>
     */
    public function charge(Order $order, string $method): array
    {
        $serverKey = trim((string) config('services.midtrans.server_key', ''));
        if ($serverKey === '' || $serverKey === 'TEMPEL_SERVER_KEY_DI_SINI') {
            throw new RuntimeException('MIDTRANS_SERVER_KEY di file .env belum diisi dengan Server Key Midtrans Sandbox yang valid.');
        }

        if (! in_array($method, self::SUPPORTED_METHODS, true)) {
            throw new InvalidArgumentException("Metode pembayaran tidak didukung: {$method}");
        }

        $orderId = 'KAEGGIE-' . $order->id . '-' . time() . '-' . Str::lower(Str::random(6));
        $grossAmount = (int) round($order->total);

        if ($grossAmount <= 0) {
            throw new InvalidArgumentException('Total pembayaran harus lebih dari 0.');
        }

        $order->loadMissing('items');
        $itemDetails = [];
        $itemsSubtotal = 0;
        foreach ($order->items as $item) {
            $unitPrice = (int) ($item->unit_price ?: $item->price);
            $quantity = (int) $item->quantity;
            $itemsSubtotal += $unitPrice * $quantity;
            $itemName = trim(
                ($item->product_name ?? 'Produk') .
                ($item->variant_name ? ' - ' . $item->variant_name : '')
            );
            $itemDetails[] = [
                'id' => (string) ($item->variant_id ?? $item->product_id),
                'price' => $unitPrice,
                'quantity' => $quantity,
                'name' => Str::limit($itemName, 50, ''),
            ];
        }

        if (! empty($itemDetails)) {
            $discountAmount = (int) ($order->discount_amount ?? 0);
            if ($discountAmount > 0) {
                $discountAmount = min($itemsSubtotal, $discountAmount);
                $label = 'Diskon ' . ($order->promo_event_name ?: 'Event');
                $itemDetails[] = [
                    'id' => 'DISCOUNT-' . ($order->promo_event_id ?: 'PROMO'),
                    'price' => -$discountAmount,
                    'quantity' => 1,
                    'name' => Str::limit($label, 50, ''),
                ];
            }

            $shippingCost = (int) $order->shipping_cost;
            $grossAmount = max(0, $itemsSubtotal - $discountAmount) + $shippingCost;
            if ($shippingCost > 0) {
                $courier = $order->shipping_courier ?: 'JNE';
                $service = $order->shipping_service ?: 'REG';
                $itemDetails[] = [
                    'id' => 'SHIPPING-' . strtoupper($courier . '-' . $service),
                    'price' => $shippingCost,
                    'quantity' => 1,
                    'name' => trim('Ongkos Kirim ' . $courier . ' ' . $service),
                ];
            }
        }

        $params = [
            'transaction_details' => [
                'order_id' => $orderId,
                'gross_amount' => $grossAmount,
            ],
            'customer_details' => [
                'first_name' => $order->recipient_name ?: ($order->user->name ?? 'Pelanggan Kaeggie'),
                'email' => $order->user->email ?? 'customer@kaeggie.com',
                'phone' => $order->phone ?: '081234567890',
            ],
        ];

        if (! empty($itemDetails)) {
            $params['item_details'] = $itemDetails;
        }

        switch ($method) {
            case 'qris':
                $params['payment_type'] = 'qris';
                break;

            case 'bca_va':
            case 'bni_va':
            case 'bri_va':
                $bank = str_replace('_va', '', $method);
                $params['payment_type'] = 'bank_transfer';
                $params['bank_transfer'] = [
                    'bank' => $bank,
                ];
                break;

            case 'mandiri_bill':
                $params['payment_type'] = 'echannel';
                $params['echannel'] = [
                    'bill_info1' => 'Payment:',
                    'bill_info2' => 'Kaeggie Order',
                ];
                break;
        }

        $response = CoreApi::charge($params);

        $qrisUrl = null;
        $qrString = $response->qr_string ?? null;
        $vaNumber = null;
        $billerCode = null;
        $billKey = null;

        if ($method === 'qris') {
            $actions = $response->actions ?? [];
            foreach ($actions as $action) {
                $name = is_array($action) ? ($action['name'] ?? null) : ($action->name ?? null);
                $url = is_array($action) ? ($action['url'] ?? null) : ($action->url ?? null);
                if ($name === 'generate-qr-code' && $url) {
                    $qrisUrl = $url;
                    break;
                }
            }
        } elseif (in_array($method, ['bca_va', 'bni_va', 'bri_va'], true)) {
            $vaNumbers = $response->va_numbers ?? [];
            if (! empty($vaNumbers)) {
                $firstVa = $vaNumbers[0];
                $vaNumber = is_array($firstVa) ? ($firstVa['va_number'] ?? null) : ($firstVa->va_number ?? null);
            }
        } elseif ($method === 'mandiri_bill') {
            $billerCode = $response->biller_code ?? null;
            $billKey = $response->bill_key ?? null;
            $vaNumber = $billKey;
        }

        return [
            'payment_reference' => $response->order_id ?? $orderId,
            'transaction_id' => $response->transaction_id ?? null,
            'payment_type' => $response->payment_type ?? ($params['payment_type'] ?? null),
            'qris_url' => $qrisUrl,
            'qr_string' => $qrString,
            'va_number' => $vaNumber,
            'biller_code' => $billerCode,
            'bill_key' => $billKey,
            'expiry_time' => $response->expiry_time ?? null,
            'raw_response' => json_decode(json_encode($response), true) ?: [],
        ];
    }

    /**
     * Verify Midtrans webhook notification signature.
     */
    public function verifySignature(array $payload): bool
    {
        $orderId = (string) ($payload['order_id'] ?? '');
        $statusCode = (string) ($payload['status_code'] ?? '');
        $grossAmount = (string) ($payload['gross_amount'] ?? '');
        $signatureKey = (string) ($payload['signature_key'] ?? '');
        $serverKey = trim((string) config('services.midtrans.server_key', ''));

        if ($orderId === '' || $statusCode === '' || $grossAmount === '' || $signatureKey === '' || $serverKey === '') {
            return false;
        }

        $expected = hash('sha512', $orderId . $statusCode . $grossAmount . $serverKey);

        return hash_equals($expected, $signatureKey);
    }

    /**
     * Fetch transaction status directly from Midtrans Core API.
     *
     * @return array<string, mixed>
     */
    public function checkTransactionStatus(string $orderId): array
    {
        $serverKey = trim((string) config('services.midtrans.server_key', ''));
        if ($serverKey === '' || $serverKey === 'TEMPEL_SERVER_KEY_DI_SINI') {
            throw new RuntimeException('MIDTRANS_SERVER_KEY di file .env belum diisi dengan Server Key Midtrans Sandbox yang valid.');
        }

        $response = Transaction::status($orderId);

        return json_decode(json_encode($response), true) ?: [];
    }

    /**
     * Best-effort cancel of a previous pending Midtrans transaction.
     */
    public function cancelTransaction(string $orderId): void
    {
        $serverKey = trim((string) config('services.midtrans.server_key', ''));
        if ($serverKey === '' || $serverKey === 'TEMPEL_SERVER_KEY_DI_SINI') {
            return;
        }

        Transaction::cancel($orderId);
    }

    /**
     * Idempotently synchronize an order's and payment's status from a Midtrans payload.
     *
     * @param array<string, mixed> $payload
     */
    public function syncOrderPaymentStatus(Order $order, array $payload): Order
    {
        return DB::transaction(function () use ($order, $payload) {
            /** @var Order $lockedOrder */
            $lockedOrder = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            $midtransOrderId = $payload['order_id'] ?? $lockedOrder->payment_reference;
            $payment = $midtransOrderId
                ? Payment::where('midtrans_order_id', $midtransOrderId)->lockForUpdate()->first()
                : null;

            if (! $payment) {
                $payment = $lockedOrder->payments()->latest('id')->lockForUpdate()->first();
            }

            if ($lockedOrder->payment_status === 'paid') {
                if ($payment && $payment->status !== 'paid') {
                    $payment->update([
                        'status' => 'paid',
                        'transaction_id' => $payload['transaction_id'] ?? $payment->transaction_id,
                        'payment_type' => $payload['payment_type'] ?? $payment->payment_type,
                        'paid_at' => $payment->paid_at ?? $lockedOrder->paid_at ?? now(),
                        'raw_response' => $payload,
                    ]);
                }

                return $lockedOrder;
            }

            $transactionStatus = (string) ($payload['transaction_status'] ?? '');
            $fraudStatus = $payload['fraud_status'] ?? null;

            $newStatus = null;
            if (
                $transactionStatus === 'settlement' ||
                ($transactionStatus === 'capture' && ($fraudStatus === null || $fraudStatus === 'accept'))
            ) {
                $newStatus = 'paid';
            } elseif ($transactionStatus === 'expire') {
                $newStatus = 'expired';
            } elseif (in_array($transactionStatus, ['cancel', 'deny'], true)) {
                $newStatus = 'failed';
            } elseif ($transactionStatus === 'pending') {
                $newStatus = 'pending';
            }

            if ($newStatus === null) {
                return $lockedOrder;
            }

            $previousStatus = $lockedOrder->payment_status;
            $paidAt = $newStatus === 'paid' ? ($lockedOrder->paid_at ?? now()) : $lockedOrder->paid_at;

            $lockedOrder->update([
                'payment_status' => $newStatus,
                'paid_at' => $paidAt,
            ]);

            // Kembalikan stok secara idempoten ke varian hanya saat transisi dari pending -> expired / failed
            if ($previousStatus === 'pending' && in_array($newStatus, ['expired', 'failed'], true)) {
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

            if ($payment && $payment->status !== 'paid') {
                $payment->update([
                    'status' => $newStatus,
                    'transaction_id' => $payload['transaction_id'] ?? $payment->transaction_id,
                    'payment_type' => $payload['payment_type'] ?? $payment->payment_type,
                    'paid_at' => $newStatus === 'paid' ? ($payment->paid_at ?? $paidAt) : $payment->paid_at,
                    'raw_response' => $payload,
                ]);
            }

            return $lockedOrder->fresh();
        });
    }
}
