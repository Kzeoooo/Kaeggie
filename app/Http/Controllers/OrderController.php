<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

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

    public function paymentStatus(Request $request, Order $order): JsonResponse
    {
        $user = $request->user();
        if ($order->user_id !== $user->id && $user->role !== 'admin') {
            abort(403);
        }

        return response()->json([
            'payment_status' => $order->payment_status ?? 'pending',
            'paid_at' => $order->paid_at?->toIso8601String(),
        ]);
    }
}
