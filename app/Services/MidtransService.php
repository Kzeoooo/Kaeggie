<?php

namespace App\Services;

use App\Models\Order;
use InvalidArgumentException;
use Midtrans\Config;
use Midtrans\CoreApi;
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
        $serverKey = config('services.midtrans.server_key');
        if (empty($serverKey)) {
            throw new RuntimeException('Midtrans server key belum dikonfigurasi.');
        }

        Config::$serverKey = $serverKey;
        Config::$isProduction = (bool) config('services.midtrans.is_production', false);
        Config::$isSanitized = true;
    }

    /**
     * Charge an order through Midtrans Core API.
     *
     * @return array<string, mixed>
     */
    public function charge(Order $order, string $method): array
    {
        if (! in_array($method, self::SUPPORTED_METHODS, true)) {
            throw new InvalidArgumentException("Metode pembayaran tidak didukung: {$method}");
        }

        $orderId = 'KAEGGIE-' . $order->id . '-' . time();
        $grossAmount = (int) round($order->total);

        if ($grossAmount <= 0) {
            throw new InvalidArgumentException('Total pembayaran harus lebih dari 0.');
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
            'qris_url' => $qrisUrl,
            'qr_string' => $qrString,
            'va_number' => $vaNumber,
            'biller_code' => $billerCode,
            'bill_key' => $billKey,
            'expiry_time' => $response->expiry_time ?? null,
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
        $serverKey = (string) config('services.midtrans.server_key', '');

        if ($orderId === '' || $statusCode === '' || $grossAmount === '' || $signatureKey === '' || $serverKey === '') {
            return false;
        }

        $expected = hash('sha512', $orderId . $statusCode . $grossAmount . $serverKey);

        return hash_equals($expected, $signatureKey);
    }
}
