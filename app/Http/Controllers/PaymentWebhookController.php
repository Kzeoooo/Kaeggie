<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\MidtransService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentWebhookController extends Controller
{
    public function handle(Request $request, MidtransService $midtrans): JsonResponse
    {
        $payload = $request->all();

        if (! $midtrans->verifySignature($payload)) {
            return response()->json(['message' => 'Invalid signature'], 403);
        }

        $orderId = $payload['order_id'] ?? null;
        $order = $orderId ? Order::where('payment_reference', $orderId)->first() : null;

        if (! $order) {
            return response()->json(['message' => 'Order not found'], 404);
        }

        // Idempotent: jika sudah paid, langsung balas 200 OK
        if ($order->payment_status === 'paid') {
            return response()->json(['message' => 'Already paid'], 200);
        }

        $transactionStatus = $payload['transaction_status'] ?? '';
        $fraudStatus = $payload['fraud_status'] ?? 'accept';

        if ($transactionStatus === 'settlement' || ($transactionStatus === 'capture' && $fraudStatus !== 'challenge')) {
            $order->update([
                'payment_status' => 'paid',
                'paid_at' => $order->paid_at ?? now(),
            ]);
        } elseif ($transactionStatus === 'expire') {
            $order->update([
                'payment_status' => 'expired',
            ]);
        } elseif (in_array($transactionStatus, ['cancel', 'deny'], true)) {
            $order->update([
                'payment_status' => 'failed',
            ]);
        } elseif ($transactionStatus === 'pending') {
            $order->update([
                'payment_status' => 'pending',
            ]);
        }

        return response()->json(['message' => 'OK'], 200);
    }
}
