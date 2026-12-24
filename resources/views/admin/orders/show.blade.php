<x-app-layout>
    <x-slot name="header">
        <div class="max-w-[1600px] mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
            <div>
                <h2 class="font-extrabold font-display text-2xl text-brand-ink leading-tight flex items-center gap-3">
                    <a href="{{ route('admin.orders.index') }}" class="text-brand-gray hover:text-brand-pink-600 transition-colors">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
                    </a>
                    Order Details <span class="text-brand-gray">#{{ $order->id }}</span>
                </h2>
            </div>
            
            @php
                $statusColors = [
                    'pending' => 'bg-yellow-100 text-yellow-800 border-yellow-200',
                    'processing' => 'bg-blue-100 text-blue-800 border-blue-200',
                    'shipped' => 'bg-purple-100 text-purple-800 border-purple-200',
                    'delivered' => 'bg-green-100 text-green-800 border-green-200',
                    'cancelled' => 'bg-red-100 text-red-800 border-red-200',
                ];
                $statusBadge = $statusColors[$order->status] ?? 'bg-gray-100 text-gray-800';

                $paymentStatusMap = [
                    'paid' => ['label' => 'Sudah Dibayar (Paid)', 'class' => 'bg-green-100 text-green-800 border-green-200'],
                    'pending' => ['label' => 'Belum Dibayar (Pending)', 'class' => 'bg-amber-100 text-amber-800 border-amber-200'],
                    'failed' => ['label' => 'Pembayaran Gagal', 'class' => 'bg-red-100 text-red-800 border-red-200'],
                    'expired' => ['label' => 'Pembayaran Kedaluwarsa', 'class' => 'bg-stone-100 text-stone-700 border-stone-200'],
                ];
                $paymentBadge = $paymentStatusMap[$order->payment_status] ?? ['label' => ucfirst((string) $order->payment_status), 'class' => 'bg-gray-100 text-gray-800 border-gray-200'];
            @endphp
            <div class="flex flex-wrap items-center gap-3">
                <div class="px-4 py-2 rounded-xl border {{ $paymentBadge['class'] }} font-bold text-sm">
                    {{ $paymentBadge['label'] }}
                </div>
                <div class="px-4 py-2 rounded-xl border {{ $statusBadge }} font-bold uppercase tracking-wider text-sm flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-current animate-pulse"></span>
                    {{ $order->status }}
                </div>
            </div>
        </div>
    </x-slot>

    <div class="py-10">
        <div class="max-w-[1600px] mx-auto px-4 sm:px-6 lg:px-8">
            
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                
                <div class="lg:col-span-2 space-y-8">
                    <div class="bg-white border border-brand-gray-light/40 rounded-3xl shadow-sm overflow-hidden p-8">
                        <h3 class="text-xl font-bold font-display text-brand-ink mb-6 flex items-center gap-2">
                            <svg class="w-6 h-6 text-brand-ink" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path></svg>
                            Items Ordered
                        </h3>
                        
                        <div class="overflow-x-auto">
                            <table class="w-full text-left">
                                <thead class="border-b border-gray-100 text-gray-500 text-sm uppercase tracking-wider">
                                    <tr>
                                        <th class="py-4 font-bold">Product</th>
                                        <th class="py-4 font-bold text-center">Qty</th>
                                        <th class="py-4 font-bold text-right">Price</th>
                                        <th class="py-4 font-bold text-right">Total</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-50">
                                    @foreach($order->items as $item)
                                        @php
                                            $itemUnitPrice = (int) ($item->unit_price ?: $item->price);
                                            $itemThumb = $item->variant?->image_url ?? $item->product?->image_url ?? asset('images/brand/logo-stacked-dark.png');
                                            $itemTitle = $item->product_name ?? $item->product?->name ?? 'Product Deleted';
                                            $itemVariant = $item->variant_name ?? $item->variant?->name;
                                        @endphp
                                        <tr>
                                            <td class="py-4">
                                                <div class="flex items-center gap-4">
                                                    <div class="h-16 w-16 rounded-xl bg-gray-100 border border-gray-100 flex-shrink-0 overflow-hidden">
                                                        <img src="{{ $itemThumb }}" alt="{{ $itemTitle }}" class="w-full h-full object-cover">
                                                    </div>
                                                    <div>
                                                        <p class="font-bold text-brand-ink">{{ $itemTitle }}</p>
                                                        @if($itemVariant)
                                                            <p class="text-xs text-brand-pink-600 font-semibold">Ukuran: {{ $itemVariant }}</p>
                                                        @endif
                                                        <p class="text-xs text-brand-gray">SKU: #{{ $item->variant_id ?? $item->product_id }}</p>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="py-4 text-center font-semibold text-brand-gray tabular-nums">x{{ $item->quantity }}</td>
                                            <td class="py-4 text-right text-brand-gray tabular-nums">{{ \App\Support\Money::idr($itemUnitPrice) }}</td>
                                            <td class="py-4 text-right font-bold text-brand-ink tabular-nums">{{ \App\Support\Money::idr($item->quantity * $itemUnitPrice) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                                <tfoot class="border-t-2 border-brand-gray-light/40">
                                    <tr>
                                        <td colspan="3" class="pt-6 text-right text-brand-gray">Subtotal</td>
                                        <td class="pt-6 text-right font-bold text-brand-ink tabular-nums">{{ \App\Support\Money::idr($order->subtotal ?: $order->total) }}</td>
                                    </tr>
                                    @if((int) ($order->discount_amount ?? 0) > 0)
                                        <tr>
                                            <td colspan="3" class="pt-2 text-right text-emerald-700 font-semibold">
                                                Diskon Event{{ $order->promo_event_name ? ' (' . $order->promo_event_name . ')' : '' }}
                                            </td>
                                            <td class="pt-2 text-right font-bold text-emerald-700 tabular-nums">
                                                -{{ \App\Support\Money::idr($order->discount_amount) }}
                                            </td>
                                        </tr>
                                    @endif
                                    <tr>
                                        <td colspan="3" class="pt-2 text-right text-brand-gray">
                                            Shipping ({{ $order->shipping_courier ?: 'JNE' }} {{ $order->shipping_service ?: 'REG' }})
                                            @if($order->shipping_weight_g || $order->shipping_chargeable_kg || $order->shipping_etd)
                                                <span class="block text-xs text-brand-gray">
                                                    @if($order->shipping_weight_g)
                                                        Berat paket {{ number_format($order->shipping_weight_g / 1000, 2, ',', '.') }} kg
                                                    @endif
                                                    @if($order->shipping_chargeable_kg)
                                                        &middot; Ditagih {{ $order->shipping_chargeable_kg }} kg
                                                    @endif
                                                    @if($order->shipping_etd)
                                                        &middot; Est. {{ $order->shipping_etd }}
                                                    @endif
                                                </span>
                                            @endif
                                        </td>
                                        <td class="pt-2 text-right font-semibold text-brand-pink-600 tabular-nums">
                                            {{ (int) $order->shipping_cost > 0 ? \App\Support\Money::idr($order->shipping_cost) : 'Free' }}
                                        </td>
                                    </tr>
                                    <tr>
                                        <td colspan="3" class="pt-4 text-right text-xl font-bold text-brand-ink">Grand Total</td>
                                        <td class="pt-4 text-right text-2xl font-extrabold font-display text-brand-ink tabular-nums">{{ \App\Support\Money::idr($order->total) }}</td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>

                    @if($order->promo_event_id || $order->promo_event_name || $order->trade_in_image_path || $order->motif_note)
                        <div class="bg-white border border-brand-gray-light/40 rounded-3xl p-8 shadow-sm space-y-5">
                            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 pb-3">
                                <h3 class="text-lg font-bold font-display text-brand-ink">Promo Event &amp; Verifikasi Trade-In</h3>
                                @if($order->promo_event_name)
                                    <span class="px-3 py-1 rounded-full bg-brand-pink-soft text-brand-pink-600 text-xs font-bold">
                                        {{ $order->promo_event_name }}
                                    </span>
                                @endif
                            </div>

                            @if($order->motif_note)
                                <div class="p-4 rounded-2xl bg-brand-surface border border-brand-gray-light/40 text-sm">
                                    <p class="text-xs font-bold uppercase tracking-wider text-brand-gray mb-1">Catatan Pilihan Motif</p>
                                    <p class="text-brand-ink">{{ $order->motif_note }}</p>
                                </div>
                            @endif

                            @if($order->trade_in_image_path)
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 items-start">
                                    <div class="space-y-2">
                                        <p class="text-xs font-bold uppercase tracking-wider text-brand-gray">Foto Bantal Lama (Trade-In)</p>
                                        <a href="{{ $order->trade_in_image_url }}" target="_blank" class="block rounded-2xl overflow-hidden border border-stone-200 bg-stone-50">
                                            <img src="{{ $order->trade_in_image_url }}" alt="Foto bantal trade-in" class="w-full max-h-64 object-contain">
                                        </a>
                                    </div>

                                    <form method="POST" action="{{ route('admin.orders.updateTradeInStatus', $order) }}" class="space-y-4">
                                        @csrf
                                        @method('PATCH')
                                        <div>
                                            <label class="block text-xs font-bold text-brand-ink mb-1">Status Verifikasi Trade-In</label>
                                            <select name="trade_in_status" class="w-full rounded-xl border-stone-300 bg-white text-sm text-brand-ink focus:border-brand-pink focus:ring-brand-pink/20">
                                                <option value="pending" {{ ($order->trade_in_status ?? 'pending') === 'pending' ? 'selected' : '' }}>Menunggu Verifikasi</option>
                                                <option value="approved" {{ $order->trade_in_status === 'approved' ? 'selected' : '' }}>Disetujui</option>
                                                <option value="rejected" {{ $order->trade_in_status === 'rejected' ? 'selected' : '' }}>Ditolak</option>
                                            </select>
                                        </div>
                                        <div>
                                            <label class="block text-xs font-bold text-brand-ink mb-1">Catatan Admin (Opsional)</label>
                                            <textarea name="trade_in_notes" rows="2" class="w-full rounded-xl border-stone-300 bg-white text-sm text-brand-ink focus:border-brand-pink focus:ring-brand-pink/20">{{ old('trade_in_notes', $order->trade_in_notes) }}</textarea>
                                        </div>
                                        <button type="submit" class="px-5 py-2.5 rounded-xl bg-brand-pink-600 text-white text-sm font-semibold hover:bg-brand-ink transition-colors">
                                            Simpan Verifikasi
                                        </button>
                                    </form>
                                </div>
                            @endif
                        </div>
                    @endif

                    <div class="bg-white border border-brand-gray-light/40 rounded-3xl p-8 shadow-sm space-y-5">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 pb-3">
                            <h3 class="text-lg font-bold font-display text-brand-ink">Pengiriman Manual (JNE)</h3>
                            <a href="{{ route('admin.orders.label', $order) }}" target="_blank"
                               class="inline-flex items-center px-4 py-2 rounded-xl bg-brand-surface border border-stone-300 text-xs font-semibold text-brand-pink-600 hover:border-brand-pink transition-colors">
                                Cetak Label &rarr;
                            </a>
                        </div>

                        @if($order->tracking_number)
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-sm bg-green-50 border border-green-200 rounded-2xl p-4">
                                <div>
                                    <span class="block text-xs text-green-800 font-semibold uppercase">Nomor Resi</span>
                                    <span class="font-mono font-bold text-green-900">{{ $order->tracking_number }}</span>
                                </div>
                                <div>
                                    <span class="block text-xs text-green-800 font-semibold uppercase">Tanggal Kirim</span>
                                    <span class="font-semibold text-green-900">{{ $order->shipped_at ? $order->shipped_at->format('d M Y') : '-' }}</span>
                                </div>
                                <div>
                                    <span class="block text-xs text-green-800 font-semibold uppercase">Ongkir Aktual</span>
                                    <span class="font-semibold text-green-900 tabular-nums">{{ $order->shipping_actual_cost !== null ? \App\Support\Money::idr($order->shipping_actual_cost) : '-' }}</span>
                                </div>
                            </div>
                        @endif

                        @if(session('success'))
                            <div class="p-3 rounded-xl bg-green-50 border border-green-200 text-green-800 text-sm font-medium">{{ session('success') }}</div>
                        @endif
                        @if($errors->any())
                            <div class="p-3 rounded-xl bg-red-50 border border-red-200 text-red-700 text-sm">{{ $errors->first() }}</div>
                        @endif

                        <form method="POST" action="{{ route('admin.orders.ship', $order) }}" class="space-y-4">
                            @csrf
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                                <div>
                                    <label class="block text-xs font-semibold text-brand-ink mb-1">Nomor Resi *</label>
                                    <input type="text" name="tracking_number" required
                                           value="{{ old('tracking_number', $order->tracking_number) }}"
                                           placeholder="Contoh: JNE1234567890"
                                           class="w-full rounded-xl border-stone-300 text-sm">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-brand-ink mb-1">Tanggal Kirim *</label>
                                    <input type="date" name="shipped_at" required
                                           value="{{ old('shipped_at', $order->shipped_at?->format('Y-m-d') ?? now()->format('Y-m-d')) }}"
                                           class="w-full rounded-xl border-stone-300 text-sm">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-brand-ink mb-1">Ongkir Sebenarnya di Gerai (Opsional)</label>
                                    <input type="number" name="shipping_actual_cost" min="0" step="1"
                                           value="{{ old('shipping_actual_cost', $order->shipping_actual_cost) }}"
                                           placeholder="Rupiah"
                                           class="w-full rounded-xl border-stone-300 text-sm tabular-nums">
                                </div>
                            </div>
                            <div class="flex justify-end">
                                <button type="submit"
                                        class="px-8 py-3 rounded-2xl bg-brand-pink-600 text-white text-sm font-semibold hover:bg-brand-ink transition-colors shadow-sm">
                                    Tandai Dikirim
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="space-y-6">
                    
                    <div class="bg-brand-ink text-white rounded-3xl p-8 shadow-xl relative overflow-hidden group">
                        <div class="absolute top-0 right-0 w-32 h-32 bg-white/10 rounded-full blur-3xl -mr-10 -mt-10"></div>
                        
                        <h3 class="text-lg font-bold font-display mb-4 flex items-center gap-2 relative z-10">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                            Manage Status
                        </h3>

                        <form method="POST" action="{{ route('admin.orders.updateStatus', $order) }}" class="space-y-4 relative z-10">
                            @csrf
                            @method('PATCH')
                            
                            <div>
                                <label class="text-xs text-gray-200 uppercase font-bold tracking-wider">Change Status To:</label>
                                <select name="status" class="w-full mt-1 bg-white/10 border border-white/20 text-white rounded-xl focus:ring-brand-cyan focus:border-brand-cyan py-3 px-4 cursor-pointer">
                                    <option value="pending" class="text-gray-900" {{ $order->status == 'pending' ? 'selected' : '' }}>Pending</option>
                                    <option value="processing" class="text-gray-900" {{ $order->status == 'processing' ? 'selected' : '' }}>Processing</option>
                                    <option value="shipped" class="text-gray-900" {{ $order->status == 'shipped' ? 'selected' : '' }}>Shipped</option>
                                    <option value="delivered" class="text-gray-900" {{ $order->status == 'delivered' ? 'selected' : '' }}>Delivered</option>
                                    <option value="cancelled" class="text-gray-900" {{ $order->status == 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                                </select>
                            </div>

                            <button type="submit" class="w-full bg-brand-pink-600 hover:bg-white hover:text-brand-ink text-white font-semibold py-3 px-4 rounded-2xl transition-all shadow-lg flex justify-center items-center gap-2">
                                Update Status
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                            </button>
                        </form>
                    </div>

                    <div class="bg-white border border-brand-gray-light/40 rounded-3xl p-6 shadow-sm">
                        <h4 class="font-bold text-brand-gray uppercase text-xs tracking-wider mb-4 border-b border-gray-100 pb-2">Payment Info</h4>
                        <div class="space-y-3 text-sm">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-brand-gray">Status Pembayaran</span>
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold border {{ $paymentBadge['class'] }}">
                                    {{ $paymentBadge['label'] }}
                                </span>
                            </div>
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-brand-gray">Metode</span>
                                <span class="font-semibold text-brand-ink uppercase">{{ $order->payment_method ? str_replace('_', ' ', $order->payment_method) : '-' }}</span>
                            </div>
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-brand-gray">Referensi</span>
                                <span class="font-mono text-xs text-brand-ink">{{ $order->payment_reference ?? '-' }}</span>
                            </div>
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-brand-gray">Waktu Bayar</span>
                                <span class="font-medium text-brand-ink">{{ $order->paid_at ? $order->paid_at->format('d M Y H:i') : '-' }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white border border-brand-gray-light/40 rounded-3xl p-6 shadow-sm">
                        <h4 class="font-bold text-brand-gray uppercase text-xs tracking-wider mb-4 border-b border-gray-100 pb-2">Customer Info</h4>
                        <div class="flex items-start gap-4">
                            <div class="w-12 h-12 bg-gray-100 rounded-full flex items-center justify-center text-xl font-bold text-brand-ink">
                                {{ substr($order->user->name, 0, 1) }}
                            </div>
                            <div>
                                <p class="font-bold text-brand-ink text-lg">{{ $order->user->name }}</p>
                                <p class="text-brand-gray text-sm">{{ $order->user->email }}</p>
                                <p class="text-xs text-brand-gray mt-1">Member since {{ $order->user->created_at->format('Y') }}</p>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white border border-brand-gray-light/40 rounded-3xl p-6 shadow-sm">
                        <h4 class="font-bold text-brand-gray uppercase text-xs tracking-wider mb-4 border-b border-gray-100 pb-2">Shipping Details</h4>
                        
                        <div class="space-y-4">
                            <div class="flex gap-3">
                                <svg class="w-5 h-5 text-brand-ink shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                                <div>
                                    <p class="text-xs text-brand-gray">Recipient</p>
                                    <p class="font-bold text-brand-ink">{{ $order->recipient_name }}</p>
                                </div>
                            </div>
                            
                            <div class="flex gap-3">
                                <svg class="w-5 h-5 text-brand-ink shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"></path></svg>
                                <div>
                                    <p class="text-xs text-brand-gray">Phone</p>
                                    <p class="font-bold text-brand-ink">{{ $order->phone }}</p>
                                </div>
                            </div>

                            <div class="flex gap-3">
                                <svg class="w-5 h-5 text-brand-ink shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                                <div>
                                    <p class="text-xs text-brand-gray">Address</p>
                                    <p class="font-medium text-brand-ink leading-relaxed">{{ $order->address }}</p>
                                    @if($order->destination_area_name)
                                        <p class="text-xs font-semibold text-brand-ink mt-1">{{ $order->destination_area_name }}</p>
                                    @endif
                                    @if($order->shipping_city || $order->shipping_province)
                                        <p class="text-xs text-brand-gray mt-1">{{ $order->shipping_city }}{{ $order->shipping_city && $order->shipping_province ? ', ' : '' }}{{ $order->shipping_province }}</p>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>