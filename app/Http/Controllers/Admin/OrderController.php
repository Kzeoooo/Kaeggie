<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $query = Order::with(['user', 'items.product'])->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('payment_status')) {
            $query->where('payment_status', $request->payment_status);
        }

        if ($request->boolean('needs_shipping')) {
            $query->where('payment_status', 'paid')
                ->whereNull('shipped_at')
                ->whereNotIn('status', ['shipped', 'delivered', 'cancelled']);
        }

        $orders = $query->paginate(15)->appends($request->only('status', 'payment_status', 'needs_shipping'));

        return view('admin.orders.index', compact('orders'));
    }

    public function show(Order $order)
    {
        $order->load(['user', 'items.product', 'items.variant']);

        return view('admin.orders.show', compact('order'));
    }

    public function label(Order $order)
    {
        $order->load(['user', 'items.product', 'items.variant']);

        return view('admin.orders.label', compact('order'));
    }

    public function markShipped(Request $request, Order $order)
    {
        $validated = $request->validate([
            'tracking_number' => ['required', 'string', 'max:100'],
            'shipped_at' => ['required', 'date'],
            'shipping_actual_cost' => ['nullable', 'integer', 'min:0', 'max:10000000'],
        ], [
            'tracking_number.required' => 'Nomor resi wajib diisi.',
            'shipped_at.required' => 'Tanggal kirim wajib diisi.',
        ]);

        $order->update([
            'tracking_number' => trim($validated['tracking_number']),
            'shipped_at' => $validated['shipped_at'],
            'shipping_actual_cost' => array_key_exists('shipping_actual_cost', $validated) && $validated['shipping_actual_cost'] !== null
                ? (int) $validated['shipping_actual_cost']
                : null,
            'status' => 'shipped',
        ]);

        return redirect()
            ->route('admin.orders.show', $order)
            ->with('success', 'Pesanan berhasil ditandai dikirim.');
    }

    public function shippingReport()
    {
        $orders = Order::with('user')
            ->whereNotNull('shipping_actual_cost')
            ->latest('shipped_at')
            ->get();

        $totalCharged = (int) $orders->sum('shipping_cost');
        $totalActual = (int) $orders->sum('shipping_actual_cost');
        $totalDiff = $totalCharged - $totalActual;

        return view('admin.orders.shipping-report', compact(
            'orders',
            'totalCharged',
            'totalActual',
            'totalDiff'
        ));
    }

    public function updateTradeInStatus(Request $request, Order $order)
    {
        $validated = $request->validate([
            'trade_in_status' => 'required|in:pending,approved,rejected',
            'trade_in_notes' => 'nullable|string|max:500',
        ]);

        $order->update([
            'trade_in_status' => $validated['trade_in_status'],
            'trade_in_notes' => $validated['trade_in_notes'] ?? null,
        ]);

        return redirect()->back()->with('success', 'Status verifikasi Trade-In berhasil diperbarui.');
    }

    public function updateStatus(Request $request, Order $order)
    {
        $request->validate([
            'status' => 'required|in:pending,processing,shipped,delivered,cancelled',
        ]);

        $order->update(['status' => $request->status]);

        return redirect()->back()->with('success', 'Order status updated successfully');
    }
}
