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

        $midtrans->syncOrderPaymentStatus($order, $payload);

        return response()->json(['message' => 'OK'], 200);
    }
}
