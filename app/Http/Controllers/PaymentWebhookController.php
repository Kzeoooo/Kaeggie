<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Payment;
use App\Services\MidtransService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PaymentWebhookController extends Controller
{
    public function handle(Request $request, MidtransService $midtrans): JsonResponse
    {
        $payload = $request->all();

        if (! $midtrans->verifySignature($payload)) {
            return response()->json(['message' => 'Invalid signature'], 403);
        }

        $orderId = $payload['order_id'] ?? null;
        $payment = $orderId
            ? Payment::with('order')->where('midtrans_order_id', $orderId)->first()
            : null;
        $order = $payment?->order ?? ($orderId ? Order::where('payment_reference', $orderId)->first() : null);

        if (! $order) {
            return response()->json(['message' => 'Order not found'], 404);
        }

        $transactionStatus = (string) ($payload['transaction_status'] ?? '');
        $fraudStatus = $payload['fraud_status'] ?? null;

        if ($payment && $payment->status === 'cancelled') {
            if (
                $transactionStatus === 'settlement' ||
                ($transactionStatus === 'capture' && ($fraudStatus === null || $fraudStatus === 'accept'))
            ) {
                $existingRaw = is_array($payment->raw_response) ? $payment->raw_response : [];

                DB::transaction(function () use ($payment, $order, $payload, $existingRaw) {
                    $lockedPayment = Payment::whereKey($payment->id)->lockForUpdate()->first();
                    $lockedOrder = Order::whereKey($order->id)->lockForUpdate()->first();

                    if ($lockedPayment && $lockedPayment->status !== 'paid') {
                        $lockedPayment->update([
                            'status' => 'paid',
                            'transaction_id' => $payload['transaction_id'] ?? $lockedPayment->transaction_id,
                            'payment_type' => $payload['payment_type'] ?? $lockedPayment->payment_type,
                            'paid_at' => $lockedPayment->paid_at ?? now(),
                            'raw_response' => $payload,
                        ]);
                    }

                    if ($lockedOrder && ($lockedOrder->payment_status ?? 'pending') === 'pending') {
                        $details = $this->extractPaymentDetails($payload, $existingRaw);

                        $lockedOrder->update([
                            'payment_status' => 'paid',
                            'paid_at' => $lockedOrder->paid_at ?? now(),
                            'payment_method' => $lockedPayment?->payment_method ?? $lockedOrder->payment_method,
                            'payment_reference' => $lockedPayment?->midtrans_order_id ?? $lockedOrder->payment_reference,
                            'va_number' => $details['va_number'],
                            'qris_url' => $details['qris_url'],
                            'biller_code' => $details['biller_code'],
                        ]);
                    }
                });

                Log::critical('Pembayaran diterima pada referensi Midtrans yang sudah dibatalkan (cancelled).', [
                    'order_id' => $order->id,
                    'payment_id' => $payment->id,
                    'midtrans_order_id' => $orderId,
                    'transaction_status' => $transactionStatus,
                    'order_payment_status' => $order->payment_status,
                ]);

                $otherPendingPayments = Payment::where('order_id', $order->id)
                    ->where('id', '!=', $payment->id)
                    ->where('status', 'pending')
                    ->get();

                foreach ($otherPendingPayments as $pendingPayment) {
                    $pendingPayment->update(['status' => 'cancelled']);

                    if ($pendingPayment->midtrans_order_id) {
                        try {
                            $midtrans->cancelTransaction($pendingPayment->midtrans_order_id);
                        } catch (\Throwable $e) {
                            Log::warning('Gagal membatalkan referensi Midtrans lain yang masih pending.', [
                                'order_id' => $order->id,
                                'payment_id' => $pendingPayment->id,
                                'midtrans_order_id' => $pendingPayment->midtrans_order_id,
                                'error' => $e->getMessage(),
                            ]);
                        }
                    }
                }

                return response()->json(['message' => 'OK'], 200);
            }

            return response()->json(['message' => 'Ignored'], 200);
        }

        // Idempotent: jika sudah paid, langsung balas 200 OK
        if ($order->payment_status === 'paid' || ($payment && $payment->status === 'paid')) {
            return response()->json(['message' => 'Already paid'], 200);
        }

        $midtrans->syncOrderPaymentStatus($order, $payload);

        return response()->json(['message' => 'OK'], 200);
    }

    /**
     * Extract VA / QRIS / Mandiri Bill details from webhook payload or stored raw_response.
     *
     * @param array<string, mixed> $payload
     * @param array<string, mixed> $fallback
     * @return array{va_number: ?string, qris_url: ?string, biller_code: ?string}
     */
    private function extractPaymentDetails(array $payload, array $fallback): array
    {
        $vaNumber = $payload['va_numbers'][0]['va_number']
            ?? $payload['bill_key']
            ?? $fallback['va_numbers'][0]['va_number']
            ?? $fallback['bill_key']
            ?? null;

        $billerCode = $payload['biller_code']
            ?? $fallback['biller_code']
            ?? null;

        $qrisUrl = null;
        foreach ([$payload['actions'] ?? [], $fallback['actions'] ?? []] as $actions) {
            if (! is_array($actions)) {
                continue;
            }
            foreach ($actions as $action) {
                if (is_array($action) && ($action['name'] ?? null) === 'generate-qr-code' && ! empty($action['url'])) {
                    $qrisUrl = $action['url'];
                    break 2;
                }
            }
        }

        if ($qrisUrl === null) {
            $qrisUrl = $payload['qr_string'] ?? $fallback['qr_string'] ?? null;
        }

        return [
            'va_number' => $vaNumber,
            'qris_url' => $qrisUrl,
            'biller_code' => $billerCode,
        ];
    }
}
