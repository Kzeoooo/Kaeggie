<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\MidtransService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $orders = Order::where('user_id', $request->user()->id)->latest()->paginate(12);
        return view('orders.index', compact('orders'));
    }

    public function show(Request $request, Order $order)
    {
        if ($order->user_id !== $request->user()->id) {
            abort(403);
        }

        $order->load('items.product');
        return view('orders.show', compact('order'));
    }

    public function paymentStatus(Request $request, Order $order, MidtransService $midtrans): JsonResponse
    {
        $user = $request->user();
        if ($order->user_id !== $user->id && $user->role !== 'admin') {
            abort(403);
        }

        if (($order->payment_status ?? 'pending') === 'pending' && ! empty($order->payment_reference)) {
            $cacheKey = 'midtrans_status_sync:' . $order->id;
            $shouldSync = $request->boolean('force') || Cache::add($cacheKey, true, now()->addSeconds(3));

            if ($shouldSync) {
                try {
                    $statusPayload = $midtrans->checkTransactionStatus($order->payment_reference);
                    $order = $midtrans->syncOrderPaymentStatus($order, $statusPayload);
                } catch (\Throwable $e) {
                    Log::warning('Midtrans active status sync failed', [
                        'order_id' => $order->id,
                        'payment_reference' => $order->payment_reference,
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }

        return response()->json([
            'payment_status' => $order->payment_status ?? 'pending',
            'paid_at' => $order->paid_at?->toIso8601String(),
        ]);
    }
}
