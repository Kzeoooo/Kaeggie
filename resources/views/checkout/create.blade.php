@extends('layouts.app')

@section('content')
<div class="min-h-screen py-12 px-4 sm:px-6 lg:px-8 bg-brand-surface">
    
    <div class="max-w-6xl mx-auto mb-8 text-center lg:text-left">
        <h1 class="text-3xl font-extrabold font-display text-brand-ink tracking-tight">Checkout</h1>
        <p class="text-brand-gray mt-1">Selesaikan pesananmu dan kami akan segera mengirimkannya.</p>
    </div>

    <div class="max-w-6xl mx-auto"
         x-data="{
            areaQuery: @js(old('destination_area_name', '')),
            areaId: @js(old('destination_area_id', '')),
            areaName: @js(old('destination_area_name', '')),
            postalCode: @js(old('destination_postal_code', '')),
            areaResults: [],
            areaDropdownOpen: false,
            searchingAreas: false,
            areaError: '',
            rates: [],
            selectedService: @js(old('shipping_service', '')),
            loadingRates: false,
            rateError: '',
            subtotal: @js((int) $total),
            promoEvents: @js($promoEvents ?? []),
            selectedPromoId: @js((string) old('promo_event_id', '')),
            tradeInPreview: null,
            debounceTimer: null,
            csrfToken: @js(csrf_token()),
            areasUrl: @js(route('shipping.areas')),
            ratesUrl: @js(route('shipping.rates')),
            get selectedPromo() {
                if (!this.selectedPromoId) return null;
                return this.promoEvents.find(e => String(e.id) === String(this.selectedPromoId)) || null;
            },
            get discountAmount() {
                return this.selectedPromo ? Number(this.selectedPromo.discount_amount || 0) : 0;
            },
            get selectedRate() {
                if (!this.selectedService) return null;
                return this.rates.find(r => r.service_code === this.selectedService) || null;
            },
            get shippingCost() {
                return this.selectedRate ? Number(this.selectedRate.price) : 0;
            },
            get grandTotal() {
                return Math.max(0, this.subtotal - this.discountAmount) + this.shippingCost;
            },
            serviceLabel(opt) {
                if (!opt) return '';
                const courier = String(opt.courier_name || 'JNE').trim();
                const service = String(opt.service_name || '').trim();
                if (!service) return courier;
                if (service.toLowerCase().startsWith(courier.toLowerCase())) {
                    return service;
                }
                return `${courier} ${service}`;
            },
            onAreaInput() {
                this.areaId = '';
                this.areaName = '';
                this.postalCode = '';
                this.rates = [];
                this.selectedService = '';
                this.rateError = '';
                if (this.debounceTimer) clearTimeout(this.debounceTimer);
                const q = this.areaQuery.trim();
                if (q.length < 3) {
                    this.areaResults = [];
                    this.areaDropdownOpen = false;
                    this.areaError = '';
                    return;
                }
                this.debounceTimer = setTimeout(() => this.fetchAreas(q), 400);
            },
            async fetchAreas(q) {
                this.searchingAreas = true;
                this.areaError = '';
                try {
                    const res = await fetch(`${this.areasUrl}?q=${encodeURIComponent(q)}`, {
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        credentials: 'same-origin',
                    });
                    const data = await res.json().catch(() => null);
                    if (!res.ok) {
                        this.areaResults = [];
                        this.areaError = (data && data.message) ? data.message : 'Gagal mencari alamat.';
                        return;
                    }
                    this.areaResults = Array.isArray(data.areas) ? data.areas : [];
                    this.areaDropdownOpen = true;
                    if (this.areaResults.length === 0) {
                        this.areaError = 'Kecamatan/kode pos tidak ditemukan.';
                    }
                } catch (e) {
                    this.areaResults = [];
                    this.areaError = 'Koneksi bermasalah saat mencari alamat.';
                } finally {
                    this.searchingAreas = false;
                }
            },
            selectArea(area) {
                this.areaId = area.id;
                this.areaName = area.name;
                this.postalCode = area.postal_code || '';
                this.areaQuery = area.name;
                this.areaDropdownOpen = false;
                this.areaResults = [];
                this.areaError = '';
                this.fetchRates();
            },
            async fetchRates() {
                if (!this.areaId) return;
                this.loadingRates = true;
                this.rateError = '';
                this.rates = [];
                try {
                    const res = await fetch(this.ratesUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': this.csrfToken,
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        credentials: 'same-origin',
                        body: JSON.stringify({ area_id: this.areaId }),
                    });
                    const data = await res.json().catch(() => null);
                    if (!res.ok) {
                        this.rateError = (data && data.message) ? data.message : 'Ongkir tidak dapat dihitung.';
                        return;
                    }
                    this.rates = Array.isArray(data.rates) ? data.rates : [];
                    if (this.rates.length > 0 && !this.rates.some(r => r.service_code === this.selectedService)) {
                        this.selectedService = this.rates[0].service_code;
                    }
                } catch (e) {
                    this.rateError = 'Koneksi bermasalah saat mengambil tarif JNE.';
                } finally {
                    this.loadingRates = false;
                }
            },
            init() {
                if (this.areaId) {
                    this.fetchRates();
                }
            }
         }">
        <form method="POST" action="{{ route('checkout.store') }}" enctype="multipart/form-data">
            @csrf
            <input type="hidden" name="destination_area_id" :value="areaId">
            <input type="hidden" name="destination_area_name" :value="areaName">
            <input type="hidden" name="destination_postal_code" :value="postalCode">
            <input type="hidden" name="shipping_service" :value="selectedService">

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 lg:gap-12">
                
                <div class="lg:col-span-2 space-y-6">
                    
                    @if($errors->any())
                        <div class="bg-red-50 border border-red-200 text-red-600 px-4 py-3 rounded-xl flex items-center gap-2 animate-pulse">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                            <span>{{ $errors->first() }}</span>
                        </div>
                    @endif

                    <div class="bg-white p-6 sm:p-8 rounded-3xl border border-brand-gray-light/40 shadow-sm">
                        <h2 class="text-xl font-bold font-display text-brand-ink mb-6 flex items-center gap-2">
                            <span class="w-8 h-8 bg-brand-pink-soft rounded-xl flex items-center justify-center text-brand-ink">1</span>
                            Informasi Pengiriman
                        </h2>

                        <div class="space-y-5">
                            <div>
                                <label class="block text-sm font-semibold text-brand-ink mb-2">Nama Penerima</label>
                                <div class="relative">
                                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                        <svg class="h-5 w-5 text-brand-gray" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                                    </div>
                                    <input type="text" name="recipient_name" 
                                           class="pl-10 block w-full border-brand-gray-light/60 rounded-xl focus:ring-brand-pink focus:border-brand-pink py-3 transition-colors bg-gray-50 focus:bg-white" 
                                           required value="{{ old('recipient_name') }}" placeholder="Contoh: Budi Santoso">
                                </div>
                            </div>

                            <div>
                                <label class="block text-sm font-semibold text-brand-ink mb-2">Nomor WhatsApp / HP</label>
                                <div class="relative">
                                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                        <svg class="h-5 w-5 text-brand-gray" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"></path></svg>
                                    </div>
                                    <input type="text" name="phone" 
                                           class="pl-10 block w-full border-brand-gray-light/60 rounded-xl focus:ring-brand-pink focus:border-brand-pink py-3 transition-colors bg-gray-50 focus:bg-white" 
                                           value="{{ old('phone') }}" placeholder="08123456789">
                                </div>
                            </div>

                            <div class="relative">
                                <label class="block text-sm font-semibold text-brand-ink mb-2">Kecamatan / Kode Pos Tujuan</label>
                                <input type="text" x-model="areaQuery" @input="onAreaInput()" autocomplete="off"
                                       class="block w-full border-brand-gray-light/60 rounded-xl focus:ring-brand-pink focus:border-brand-pink py-3 px-4 transition-colors bg-gray-50 focus:bg-white"
                                       placeholder="Ketik minimal 3 karakter, mis. Cakung / Bekasi / 12250">
                                <p x-show="searchingAreas" class="text-xs text-brand-gray mt-1">Mencari wilayah...</p>
                                <p x-show="areaError && !searchingAreas" class="text-xs text-red-600 mt-1" x-text="areaError"></p>

                                <div x-show="areaDropdownOpen && areaResults.length > 0"
                                     @click.outside="areaDropdownOpen = false"
                                     class="absolute z-20 left-0 right-0 mt-1 bg-white border border-stone-300 rounded-2xl shadow-lg max-h-60 overflow-y-auto divide-y divide-stone-100">
                                    <template x-for="area in areaResults" :key="area.id">
                                        <button type="button" @click="selectArea(area)"
                                                class="w-full text-left px-4 py-3 text-sm text-brand-ink hover:bg-brand-surface transition-colors">
                                            <span x-text="area.name"></span>
                                        </button>
                                    </template>
                                </div>
                            </div>

                            {{-- Pilihan layanan JNE --}}
                            <template x-if="loadingRates">
                                <p class="text-sm text-brand-gray">Mengambil tarif pengiriman JNE...</p>
                            </template>
                            <template x-if="!loadingRates && rateError">
                                <div class="p-3 rounded-xl bg-red-50 border border-red-200 text-red-700 text-sm" x-text="rateError"></div>
                            </template>
                            <template x-if="!loadingRates && rates.length > 0">
                                <div class="p-4 rounded-2xl bg-brand-surface border border-brand-gray-light/40 space-y-2">
                                    <p class="text-xs font-bold uppercase tracking-wider text-brand-ink">Pilih Layanan JNE</p>
                                    <div class="space-y-2">
                                        <template x-for="opt in rates" :key="opt.service_code">
                                            <label class="flex items-center justify-between gap-3 p-3 rounded-xl border bg-white cursor-pointer"
                                                   :class="selectedService === opt.service_code ? 'border-brand-pink ring-1 ring-brand-pink/30' : 'border-stone-200'">
                                                <div class="flex items-center gap-2.5">
                                                    <input type="radio" :value="opt.service_code" :checked="selectedService === opt.service_code"
                                                           @change="selectedService = opt.service_code"
                                                           class="text-brand-pink-600 focus:ring-brand-pink">
                                                    <div class="text-sm">
                                                        <span class="font-bold text-brand-ink" x-text="serviceLabel(opt)"></span>
                                                    </div>
                                                </div>
                                                <span class="text-sm font-bold text-brand-pink-600 tabular-nums"
                                                      x-text="'Rp ' + Number(opt.price).toLocaleString('id-ID')"></span>
                                            </label>
                                        </template>
                                    </div>
                                </div>
                            </template>

                            <div>
                                <label class="block text-sm font-semibold text-brand-ink mb-2">Alamat Lengkap</label>
                                <div class="relative">
                                    <textarea name="address" rows="4" 
                                              class="block w-full border-brand-gray-light/60 rounded-xl focus:ring-brand-pink focus:border-brand-pink py-3 px-4 transition-colors bg-gray-50 focus:bg-white resize-none" 
                                              required placeholder="Nama Jalan, No. Rumah, Kecamatan, Kota, Kode Pos...">{{ old('address') }}</textarea>
                                </div>
                                <p class="text-xs text-brand-gray mt-2 text-right">Pastikan alamat jelas agar kurir tidak nyasar.</p>
                            </div>
                        </div>
                    </div>

                    <template x-if="promoEvents.length > 0">
                        <div class="bg-white p-6 sm:p-8 rounded-3xl border border-brand-gray-light/40 shadow-sm space-y-4">
                            <div>
                                <h2 class="text-xl font-bold font-display text-brand-ink flex items-center gap-2">
                                    <span class="px-2.5 py-0.5 bg-brand-pink-soft text-brand-pink-600 rounded-xl text-xs font-bold uppercase tracking-wider">Event</span>
                                    Pilih Promo (Opsional)
                                </h2>
                                <p class="text-sm text-brand-gray mt-1">Pilih satu promo event yang sedang aktif untuk pesanan ini.</p>
                            </div>

                            <div class="space-y-2.5">
                                <label class="flex items-center justify-between gap-3 p-3.5 rounded-2xl border cursor-pointer transition-colors"
                                       :class="!selectedPromoId ? 'border-brand-pink bg-brand-surface' : 'border-stone-200 hover:bg-stone-50'">
                                    <span class="flex items-center gap-3">
                                        <input type="radio" name="promo_event_id" value="" x-model="selectedPromoId"
                                               class="text-brand-pink-600 focus:ring-brand-pink">
                                        <span class="text-sm font-semibold text-brand-ink">Tanpa Promo</span>
                                    </span>
                                    <span class="text-xs text-brand-gray">Harga normal</span>
                                </label>

                                <template x-for="evt in promoEvents" :key="evt.id">
                                    <label class="flex items-start justify-between gap-3 p-3.5 rounded-2xl border transition-colors"
                                           :class="evt.eligible === false
                                                ? 'border-stone-200 bg-stone-50 opacity-75 cursor-not-allowed'
                                                : (String(selectedPromoId) === String(evt.id) ? 'border-brand-pink bg-brand-pink-soft/50 cursor-pointer' : 'border-stone-200 hover:bg-stone-50 cursor-pointer')">
                                        <span class="flex items-start gap-3">
                                            <input type="radio" name="promo_event_id" :value="String(evt.id)" x-model="selectedPromoId"
                                                   :disabled="evt.eligible === false"
                                                   class="mt-0.5 text-brand-pink-600 focus:ring-brand-pink disabled:cursor-not-allowed">
                                            <span>
                                                <span class="flex flex-wrap items-center gap-2">
                                                    <span class="text-sm font-bold text-brand-ink" x-text="evt.name"></span>
                                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-brand-pink-600 text-white" x-text="evt.badge_label"></span>
                                                </span>
                                                <span class="block text-xs text-brand-gray mt-0.5" x-text="evt.description || evt.summary"></span>
                                                <span x-show="evt.eligible === false && evt.ineligible_reason"
                                                      class="block text-xs font-semibold text-amber-700 mt-1"
                                                      x-text="evt.ineligible_reason"></span>
                                            </span>
                                        </span>
                                        <span class="text-sm font-bold whitespace-nowrap tabular-nums"
                                              :class="evt.eligible === false ? 'text-stone-400' : 'text-emerald-700'"
                                              x-text="evt.eligible === false ? 'Min. 3 pcs' : (evt.discount_amount > 0 ? '-Rp ' + Number(evt.discount_amount).toLocaleString('id-ID') : evt.summary)"></span>
                                    </label>
                                </template>
                            </div>

                            {{-- Upload Foto Wajib untuk Trade-In --}}
                            <template x-if="selectedPromo && selectedPromo.requires_trade_in_photo">
                                <div class="rounded-2xl border border-amber-300 bg-amber-50 p-4 space-y-3">
                                    <div>
                                        <p class="text-sm font-bold text-amber-900">Wajib: Foto Bantal Lama (Trade-In)</p>
                                        <p class="text-xs text-amber-800 mt-0.5">Unggah foto bantal yang ingin ditukar (JPG, PNG, atau WebP, maks. 5 MB). Admin akan memverifikasi foto di halaman pesanan.</p>
                                    </div>
                                    <div class="flex flex-col sm:flex-row sm:items-center gap-4">
                                        <template x-if="tradeInPreview">
                                            <img :src="tradeInPreview" alt="Preview bantal lama" class="w-20 h-20 rounded-xl object-cover border border-amber-200 bg-white shrink-0">
                                        </template>
                                        <input type="file" name="trade_in_image" accept="image/jpeg,image/png,image/webp" required
                                               @change="const f = $event.target.files[0]; tradeInPreview = f ? URL.createObjectURL(f) : null;"
                                               class="block w-full text-xs text-amber-900 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-brand-pink-600 file:text-white hover:file:bg-brand-ink">
                                    </div>
                                    @error('trade_in_image')
                                        <p class="text-xs font-semibold text-red-600">{{ $message }}</p>
                                    @enderror
                                </div>
                            </template>

                            {{-- Catatan Pilihan Motif (Opsional) untuk Pay 1 Get 3 --}}
                            <template x-if="selectedPromo && selectedPromo.type === 'pay1get3'">
                                <div class="rounded-2xl border border-brand-gray-light/40 bg-brand-surface p-4 space-y-2">
                                    <label class="block text-xs font-bold text-brand-ink">Catatan Pilihan Motif (Opsional)</label>
                                    <textarea name="motif_note" rows="2" placeholder="Contoh: Mix motif Koala, Cloud, dan Sage jika tersedia."
                                              class="w-full rounded-xl border-stone-300 bg-white text-sm text-stone-900 focus:border-brand-pink focus:ring-brand-pink/20">{{ old('motif_note') }}</textarea>
                                </div>
                            </template>
                        </div>
                    </template>

                    <div class="bg-white p-6 sm:p-8 rounded-3xl border border-brand-gray-light/40 shadow-sm">
                        <h2 class="text-xl font-bold font-display text-brand-ink mb-2 flex items-center gap-2">
                            <span class="w-8 h-8 bg-brand-pink-soft rounded-xl flex items-center justify-center text-brand-ink">2</span>
                            Metode Pembayaran
                        </h2>
                        <p class="text-sm text-brand-gray mb-6">Pilih metode pembayaran yang paling nyaman untuk Anda.</p>

                        @error('payment_method')
                            <div class="mb-4 text-sm text-red-600 font-medium">{{ $message }}</div>
                        @enderror

                        @php
                            $paymentOptions = [
                                [
                                    'value' => 'qris',
                                    'title' => 'QRIS (Instan)',
                                    'desc' => 'Scan dengan GoPay, OVO, DANA, ShopeePay, atau Mobile Banking',
                                    'badge' => 'Instan',
                                ],
                                [
                                    'value' => 'bca_va',
                                    'title' => 'BCA Virtual Account',
                                    'desc' => 'Transfer otomatis melalui BCA Mobile, KlikBCA, atau ATM BCA',
                                    'badge' => 'VA',
                                ],
                                [
                                    'value' => 'bni_va',
                                    'title' => 'BNI Virtual Account',
                                    'desc' => 'Transfer otomatis melalui BNI Mobile Banking atau ATM BNI',
                                    'badge' => 'VA',
                                ],
                                [
                                    'value' => 'bri_va',
                                    'title' => 'BRI Virtual Account',
                                    'desc' => 'Transfer otomatis melalui BRImo atau ATM BRI',
                                    'badge' => 'VA',
                                ],
                                [
                                    'value' => 'mandiri_bill',
                                    'title' => 'Mandiri Bill Payment',
                                    'desc' => 'Bayar dengan Kode Perusahaan & Nomor Pembayaran di Livin’ by Mandiri',
                                    'badge' => 'Bill',
                                ],
                            ];
                        @endphp

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            @foreach($paymentOptions as $option)
                                <label class="cursor-pointer block">
                                    <input type="radio"
                                           name="payment_method"
                                           value="{{ $option['value'] }}"
                                           class="peer sr-only"
                                           {{ old('payment_method') === $option['value'] ? 'checked' : '' }}
                                           required>
                                    <div class="h-full rounded-2xl border-2 border-brand-gray-light/50 bg-brand-surface/50 p-4 transition-all hover:bg-white peer-checked:border-brand-pink peer-checked:bg-brand-pink-soft peer-checked:shadow-md">
                                        <div class="flex items-center justify-between gap-2 mb-1">
                                            <span class="font-bold text-brand-ink">{{ $option['title'] }}</span>
                                            <span class="px-2.5 py-0.5 text-[11px] font-bold uppercase tracking-wider rounded-full bg-white text-brand-pink-600 border border-brand-pink/30">
                                                {{ $option['badge'] }}
                                            </span>
                                        </div>
                                        <p class="text-xs text-brand-gray leading-relaxed">{{ $option['desc'] }}</p>
                                    </div>
                                </label>
                            @endforeach
                        </div>
                    </div>
                    
                    <div class="block lg:hidden">
                         <a href="{{ route('cart.index') }}" class="text-brand-ink font-medium hover:underline">&larr; Kembali ke Keranjang</a>
                    </div>
                </div>

                <div class="lg:col-span-1">
                    <div class="bg-white p-6 rounded-3xl border border-brand-gray-light/40 shadow-lg sticky top-24">
                        <h3 class="text-lg font-bold font-display text-brand-ink mb-4 pb-4 border-b border-brand-gray-light/40">Ringkasan Pesanan</h3>
                        
                        <div class="space-y-4 max-h-60 overflow-y-auto pr-2 custom-scrollbar mb-6">
                            @foreach($items as $it)
                            <div class="flex justify-between items-start text-sm gap-3">
                                <div class="flex gap-3 items-center">
                                    <img src="{{ $it['variant']->image_url }}" alt="{{ $it['product']->name }}" class="w-10 h-10 rounded-lg object-cover border border-brand-gray-light/40 shrink-0">
                                    <div>
                                        <div class="text-brand-ink font-medium line-clamp-1">{{ $it['product']->name }}</div>
                                        <div class="text-xs text-brand-gray">Ukuran {{ $it['variant']->name }} &middot; {{ $it['qty'] }}x</div>
                                    </div>
                                </div>
                                <span class="font-medium text-brand-ink whitespace-nowrap tabular-nums">
                                    {{ \App\Support\Money::idr($it['line_total']) }}
                                </span>
                            </div>
                            @endforeach
                        </div>

                        <div class="border-t border-dashed border-brand-gray-light/50 pt-4 space-y-2">
                            <div class="flex justify-between text-brand-gray text-sm">
                                <span>Subtotal</span>
                                <span class="tabular-nums">{{ \App\Support\Money::idr($total) }}</span>
                            </div>
                            <template x-if="discountAmount > 0">
                                <div class="flex justify-between text-emerald-700 text-sm font-semibold">
                                    <span x-text="selectedPromo ? `Diskon (${selectedPromo.badge_label})` : 'Diskon'">Diskon</span>
                                    <span class="tabular-nums" x-text="'-Rp ' + discountAmount.toLocaleString('id-ID')"></span>
                                </div>
                            </template>
                            <div class="flex justify-between items-start text-brand-gray text-sm gap-2">
                                <div>
                                    <span x-text="selectedRate ? `Ongkir ${serviceLabel(selectedRate)}` : 'Ongkos Kirim'">Ongkos Kirim</span>
                                </div>
                                <span class="text-brand-pink-600 font-medium tabular-nums shrink-0"
                                      x-text="loadingRates ? '...' : (selectedRate ? 'Rp ' + shippingCost.toLocaleString('id-ID') : 'Pilih tujuan')">
                                    Pilih tujuan
                                </span>
                            </div>
                            <div class="flex justify-between items-center pt-2 mt-2 border-t border-brand-gray-light/40">
                                <span class="text-lg font-bold text-brand-ink">Total Bayar</span>
                                <span class="text-2xl font-extrabold font-display text-brand-ink tabular-nums"
                                      x-text="'Rp ' + grandTotal.toLocaleString('id-ID')">
                                    {{ \App\Support\Money::idr($total) }}
                                </span>
                            </div>
                            <p class="text-xs text-brand-gray text-right">Pembayaran dalam IDR</p>
                        </div>

                        <button type="submit"
                                :disabled="loadingRates || !selectedRate"
                                :class="(loadingRates || !selectedRate) ? 'opacity-60 cursor-not-allowed' : 'hover:bg-brand-ink hover:shadow-xl hover:-translate-y-1'"
                                class="w-full mt-8 py-4 bg-brand-pink-600 text-white font-semibold rounded-2xl shadow-lg transition-all duration-300 flex justify-center items-center gap-2">
                            <span>Buat Pesanan</span>
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3"></path></svg>
                        </button>

                        <div class="mt-6 grid grid-cols-3 gap-2 text-center">
                            <div class="flex flex-col items-center gap-1">
                                <svg class="w-5 h-5 text-brand-gray" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
                                <span class="text-[10px] text-brand-gray uppercase tracking-wide">Secure</span>
                            </div>
                            <div class="flex flex-col items-center gap-1">
                                <svg class="w-5 h-5 text-brand-gray" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                                <span class="text-[10px] text-brand-gray uppercase tracking-wide">Fast</span>
                            </div>
                            <div class="flex flex-col items-center gap-1">
                                <svg class="w-5 h-5 text-brand-gray" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 5.636l-3.536 3.536m0 5.656l3.536 3.536M9.172 9.172L5.636 5.636m3.536 9.192l-3.536 3.536M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-5 0a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                                <span class="text-[10px] text-brand-gray uppercase tracking-wide">Support</span>
                            </div>
                        </div>

                        <div class="mt-6 text-center lg:block hidden">
                             <a href="{{ route('cart.index') }}" class="text-sm text-brand-gray hover:text-brand-ink transition-colors">Ubah Pesanan</a>
                        </div>
                    </div>
                </div>

            </div>
        </form>
    </div>
</div>
@endsection