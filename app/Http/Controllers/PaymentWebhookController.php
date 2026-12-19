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
                DB::transaction(function () use ($payment, $order, $payload) {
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
                        $lockedOrder->update([
                            'payment_status' => 'paid',
                            'paid_at' => $lockedOrder->paid_at ?? now(),
                        ]);
                    }
                });

                Log::critical('Pembayaran diterima pada referensi Midtrans yang sudah dibatalkan (cancelled).', [
                    'order_id' => $order->id,
                    'payment_id' => $payment->id,
                    'midtrans_order_id' => $orderId,
                    'transaction_status' => $transactionStatus,
                ]);

                return response()->json(['message' => 'OK'], 200);
            }

            if (in_array($transactionStatus, ['cancel', 'expire', 'deny'], true)) {
                return response()->json(['message' => 'Ignored'], 200);
            }
        }

        // Idempotent: jika sudah paid, langsung balas 200 OK
        if ($order->payment_status === 'paid') {
            return response()->json(['message' => 'Already paid'], 200);
        }

        $midtrans->syncOrderPaymentStatus($order, $payload);

        return response()->json(['message' => 'OK'], 200);
    }
}
