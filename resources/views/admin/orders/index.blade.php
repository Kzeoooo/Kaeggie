<x-app-layout>
    <x-slot name="header">
        <div class="max-w-[1600px] mx-auto px-4 sm:px-6 lg:px-8 flex justify-between items-center">
            <h2 class="font-extrabold font-display text-2xl text-brand-ink leading-tight">
                {{ __('Order Management') }}
            </h2>
            <span class="text-sm text-brand-gray">Admin / Orders</span>
        </div>
    </x-slot>

    <div class="py-10">
        <div class="max-w-[1600px] mx-auto px-4 sm:px-6 lg:px-8">
            
            <div class="bg-white p-6 rounded-3xl border border-brand-gray-light/40 shadow-sm mb-8 flex flex-col md:flex-row justify-between items-center gap-4">
                <div>
                    <h3 class="text-lg font-bold font-display text-brand-ink">All Transactions</h3>
                    <p class="text-brand-gray text-sm">Monitor and manage all customer orders.</p>
                </div>

                <form method="GET" class="flex flex-wrap items-center gap-3 w-full md:w-auto">
                    <label class="inline-flex items-center gap-2 px-4 py-3 rounded-xl border border-brand-gray-light/60 bg-gray-50 text-sm font-semibold text-brand-ink cursor-pointer">
                        <input type="checkbox" name="needs_shipping" value="1" @checked(request()->boolean('needs_shipping'))
                               class="rounded border-stone-300 text-brand-pink-600 focus:ring-brand-pink">
                        Perlu dikirim
                    </label>
                    <a href="{{ route('admin.orders.shippingReport') }}"
                       class="px-4 py-3 rounded-xl border border-stone-300 bg-white text-sm font-semibold text-brand-ink hover:border-brand-pink transition-colors">
                        Laporan Ongkir
                    </a>
                    <div class="relative">
                        <select name="payment_status" class="appearance-none pl-4 pr-10 py-3 rounded-xl border-brand-gray-light/60 bg-gray-50 focus:bg-white focus:ring-brand-pink focus:border-brand-pink font-medium text-brand-ink cursor-pointer transition-colors">
                            <option value="">-- Semua Pembayaran --</option>
                            <option value="paid" {{ request('payment_status') == 'paid' ? 'selected' : '' }}>Sudah Dibayar (Paid)</option>
                            <option value="pending" {{ request('payment_status') == 'pending' ? 'selected' : '' }}>Belum Dibayar (Pending)</option>
                            <option value="failed" {{ request('payment_status') == 'failed' ? 'selected' : '' }}>Gagal (Failed)</option>
                            <option value="expired" {{ request('payment_status') == 'expired' ? 'selected' : '' }}>Kedaluwarsa (Expired)</option>
                        </select>
                        <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-3 text-brand-gray">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                        </div>
                    </div>
                    <div class="relative">
                        <select name="status" class="appearance-none pl-4 pr-10 py-3 rounded-xl border-brand-gray-light/60 bg-gray-50 focus:bg-white focus:ring-brand-pink focus:border-brand-pink font-medium text-brand-ink cursor-pointer transition-colors">
                            <option value="">-- All Status --</option>
                            <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>Pending</option>
                            <option value="processing" {{ request('status') == 'processing' ? 'selected' : '' }}>Processing</option>
                            <option value="shipped" {{ request('status') == 'shipped' ? 'selected' : '' }}>Shipped</option>
                            <option value="delivered" {{ request('status') == 'delivered' ? 'selected' : '' }}>Delivered</option>
                            <option value="cancelled" {{ request('status') == 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                        </select>
                        <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-3 text-brand-gray">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                        </div>
                    </div>
                    <button type="submit" class="bg-brand-pink-600 hover:bg-brand-ink text-white font-semibold py-3 px-6 rounded-2xl transition-all shadow-md hover:shadow-lg transform hover:-translate-y-1">
                        Filter
                    </button>
                </form>
            </div>

            <div class="bg-white border border-brand-gray-light/40 rounded-3xl shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-gray-50 border-b border-brand-gray-light/40 text-brand-ink uppercase text-xs tracking-wider">
                                <th class="px-8 py-5 font-bold">Order ID</th>
                                <th class="px-6 py-5 font-bold">Customer</th>
                                <th class="px-6 py-5 font-bold">Total</th>
                                <th class="px-6 py-5 font-bold">Pembayaran</th>
                                <th class="px-6 py-5 font-bold">Status Pesanan</th>
                                <th class="px-6 py-5 font-bold">Date</th>
                                <th class="px-6 py-5 font-bold text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse($orders as $order)
                                <tr class="hover:bg-gray-50 transition-colors group">
                                    <td class="px-8 py-5">
                                        <span class="font-mono font-bold text-brand-ink">#{{ $order->id }}</span>
                                    </td>
                                    <td class="px-6 py-5">
                                        <div class="font-bold text-brand-ink">{{ $order->user->name }}</div>
                                        <div class="text-xs text-brand-gray">{{ $order->user->email }}</div>
                                    </td>
                                    <td class="px-6 py-5 font-bold text-brand-ink tabular-nums whitespace-nowrap">
                                        {{ \App\Support\Money::idr($order->total) }}
                                    </td>
                                    <td class="px-6 py-5">
                                        @php
                                            $paymentStatusMap = [
                                                'paid' => ['label' => 'Sudah Dibayar', 'class' => 'bg-green-100 text-green-800 border-green-200'],
                                                'pending' => ['label' => 'Belum Dibayar', 'class' => 'bg-amber-100 text-amber-800 border-amber-200'],
                                                'failed' => ['label' => 'Gagal', 'class' => 'bg-red-100 text-red-700 border-red-200'],
                                                'expired' => ['label' => 'Kedaluwarsa', 'class' => 'bg-stone-100 text-stone-700 border-stone-200'],
                                            ];
                                            $payInfo = $paymentStatusMap[$order->payment_status] ?? ['label' => ucfirst((string) $order->payment_status), 'class' => 'bg-gray-100 text-gray-700 border-gray-200'];
                                        @endphp
                                        <div class="flex flex-col items-start gap-1">
                                            <span class="px-3 py-1 rounded-full text-xs font-bold border {{ $payInfo['class'] }}">
                                                {{ $payInfo['label'] }}
                                            </span>
                                            @if($order->payment_method)
                                                <span class="text-[11px] font-medium text-brand-gray uppercase">{{ str_replace('_', ' ', $order->payment_method) }}</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="px-6 py-5">
                                        @php
                                            $statusClasses = [
                                                'pending' => 'bg-yellow-100 text-yellow-700 border-yellow-200',
                                                'processing' => 'bg-blue-100 text-blue-700 border-blue-200',
                                                'shipped' => 'bg-purple-100 text-purple-700 border-purple-200',
                                                'delivered' => 'bg-green-100 text-green-700 border-green-200',
                                                'cancelled' => 'bg-red-100 text-red-700 border-red-200',
                                            ];
                                            $currentClass = $statusClasses[$order->status] ?? 'bg-gray-100 text-gray-700 border-gray-200';
                                        @endphp
                                        <span class="px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wide border {{ $currentClass }}">
                                            {{ $order->status }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-5 text-sm text-brand-gray">
                                        {{ $order->created_at->format('d M Y') }}
                                        <br>
                                        <span class="text-xs text-brand-gray">{{ $order->created_at->format('H:i') }}</span>
                                    </td>
                                    <td class="px-6 py-5 text-center">
                                        <a href="{{ route('admin.orders.show', $order) }}" class="inline-flex items-center gap-1 text-sm font-semibold text-brand-pink-600 hover:text-brand-ink hover:underline transition-colors">
                                            Manage
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3"></path></svg>
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-6 py-12 text-center text-gray-500">
                                        <div class="flex flex-col items-center justify-center">
                                            <div class="w-16 h-16 bg-gray-100 rounded-full flex items-center justify-center mb-4">
                                                <svg class="w-8 h-8 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path></svg>
                                            </div>
                                            <p class="text-lg font-medium">No orders found.</p>
                                            <p class="text-sm">Try adjusting your status filter.</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="mt-8">
                {{ $orders->links() }}
            </div>
        </div>
    </div>
</x-app-layout>