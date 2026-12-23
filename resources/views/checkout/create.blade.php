@extends('layouts.app')

@section('content')
<div class="min-h-screen py-12 px-4 sm:px-6 lg:px-8 bg-brand-surface">
    
    <div class="max-w-6xl mx-auto mb-8 text-center lg:text-left">
        <h1 class="text-3xl font-extrabold font-display text-brand-ink tracking-tight">Checkout</h1>
        <p class="text-brand-gray mt-1">Selesaikan pesananmu dan kami akan segera mengirimkannya.</p>
    </div>

    <div class="max-w-6xl mx-auto"
         x-data="{
            province: @js(old('shipping_province', '')),
            city: @js(old('shipping_city', '')),
            selectedService: @js(old('shipping_service', '')),
            subtotal: @js((int) $total),
            options: [],
            quote: null,
            loadingQuote: false,
            quoteError: '',
            debounceTimer: null,
            csrfToken: @js(csrf_token()),
            quoteUrl: @js(route('shipping.quote')),
            get shippingCost() {
                return this.quote ? Number(this.quote.shipping_cost) : 0;
            },
            get grandTotal() {
                return this.subtotal + this.shippingCost;
            },
            formatKg(grams) {
                const val = Number(grams || 0) / 1000;
                return val.toLocaleString('id-ID', { maximumFractionDigits: 2 });
            },
            scheduleQuote() {
                if (this.debounceTimer) clearTimeout(this.debounceTimer);
                if (!this.province || !this.city.trim()) {
                    this.quote = null;
                    this.options = [];
                    this.quoteError = '';
                    return;
                }
                this.debounceTimer = setTimeout(() => this.fetchQuote(), 400);
            },
            async fetchQuote(preferredService = '') {
                if (!this.province || !this.city.trim()) return;
                this.loadingQuote = true;
                this.quoteError = '';
                try {
                    const res = await fetch(this.quoteUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': this.csrfToken,
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        credentials: 'same-origin',
                        body: JSON.stringify({
                            shipping_province: this.province,
                            shipping_city: this.city.trim(),
                            shipping_service: preferredService || this.selectedService || null,
                        }),
                    });
                    const data = await res.json().catch(() => null);
                    if (!res.ok) {
                        this.quote = null;
                        this.options = [];
                        this.quoteError = (data && data.message) ? data.message : 'Ongkir tidak dapat dihitung.';
                        return;
                    }
                    this.options = Array.isArray(data.options) ? data.options : [];
                    this.quote = data.selected || null;
                    if (this.quote) {
                        this.selectedService = this.quote.service;
                    }
                } catch (e) {
                    this.quote = null;
                    this.options = [];
                    this.quoteError = 'Koneksi bermasalah saat menghitung ongkir. Coba lagi.';
                } finally {
                    this.loadingQuote = false;
                }
            },
            chooseService(service) {
                this.selectedService = service;
                this.fetchQuote(service);
            },
            init() {
                if (this.province && this.city.trim()) {
                    this.fetchQuote();
                }
            }
         }">
        <form method="POST" action="{{ route('checkout.store') }}">
            @csrf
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

                            <div>
                                <label class="block text-sm font-semibold text-brand-ink mb-2">Provinsi Tujuan</label>
                                <select name="shipping_province" x-model="province" @change="scheduleQuote()" required
                                        class="block w-full border-brand-gray-light/60 rounded-xl focus:ring-brand-pink focus:border-brand-pink py-3 px-4 transition-colors bg-gray-50 focus:bg-white">
                                    <option value="">-- Pilih Provinsi --</option>
                                    @foreach($provinces as $prov)
                                        <option value="{{ $prov }}" {{ old('shipping_province') === $prov ? 'selected' : '' }}>{{ $prov }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label class="block text-sm font-semibold text-brand-ink mb-2">Kota / Kabupaten</label>
                                <input type="text" name="shipping_city" x-model="city" @input="scheduleQuote()"
                                       class="block w-full border-brand-gray-light/60 rounded-xl focus:ring-brand-pink focus:border-brand-pink py-3 px-4 transition-colors bg-gray-50 focus:bg-white"
                                       required value="{{ old('shipping_city') }}" placeholder="Contoh: Kota Bekasi / Jakarta Selatan / Bandung">
                            </div>

                            {{-- Pilihan layanan pengiriman bila > 1 opsi aktif --}}
                            <template x-if="options.length > 1">
                                <div class="p-4 rounded-2xl bg-brand-surface border border-brand-gray-light/40 space-y-2">
                                    <p class="text-xs font-bold uppercase tracking-wider text-brand-ink">Pilih Layanan Pengiriman</p>
                                    <div class="space-y-2">
                                        <template x-for="opt in options" :key="opt.rate_id">
                                            <label class="flex items-center justify-between gap-3 p-3 rounded-xl border bg-white cursor-pointer"
                                                   :class="selectedService === opt.service ? 'border-brand-pink ring-1 ring-brand-pink/30' : 'border-stone-200'">
                                                <div class="flex items-center gap-2.5">
                                                    <input type="radio" :value="opt.service" :checked="selectedService === opt.service"
                                                           @change="chooseService(opt.service)"
                                                           class="text-brand-pink-600 focus:ring-brand-pink">
                                                    <div class="text-sm">
                                                        <span class="font-bold text-brand-ink" x-text="`${opt.courier} ${opt.service}`"></span>
                                                        <span class="text-xs text-brand-gray ml-1" x-show="opt.etd" x-text="`Est. ${opt.etd}`"></span>
                                                    </div>
                                                </div>
                                                <span class="text-sm font-bold text-brand-pink-600 tabular-nums"
                                                      x-text="'Rp ' + Number(opt.shipping_cost).toLocaleString('id-ID')"></span>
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
                                    Rp {{ number_format($it['unit_price'] * $it['qty'], 0, ',', '.') }}
                                </span>
                            </div>
                            @endforeach
                        </div>

                        <div class="border-t border-dashed border-brand-gray-light/50 pt-4 space-y-2">
                            <div class="flex justify-between text-brand-gray text-sm">
                                <span>Subtotal</span>
                                <span class="tabular-nums">Rp {{ number_format($total, 0, ',', '.') }}</span>
                            </div>
                            <div class="flex justify-between items-start text-brand-gray text-sm gap-2">
                                <div>
                                    <span x-text="quote ? `Ongkir ${quote.courier} ${quote.service}` : 'Ongkos Kirim'">Ongkos Kirim</span>
                                    <template x-if="loadingQuote">
                                        <span class="block text-[11px] text-brand-gray">Menghitung ongkir...</span>
                                    </template>
                                    <template x-if="!loadingQuote && quoteError">
                                        <span class="block text-[11px] text-red-600 font-medium" x-text="quoteError"></span>
                                    </template>
                                    <template x-if="!loadingQuote && quote">
                                        <span class="block text-[11px] text-brand-gray">
                                            <span x-text="`Berat paket ${formatKg(quote.actual_weight_g)} kg`"></span>
                                            <template x-if="quote.volumetric_used">
                                                <span x-text="` (volume ${formatKg(quote.volumetric_info_g)} kg)`"></span>
                                            </template>
                                            <span x-text="` → ditagih ${quote.chargeable_kg} kg × Rp ${Number(quote.rate_per_kg).toLocaleString('id-ID')}/kg`"></span>
                                            <template x-if="quote.etd">
                                                <span x-text="`, estimasi ${quote.etd}`"></span>
                                            </template>
                                        </span>
                                    </template>
                                </div>
                                <span class="text-brand-pink-600 font-medium tabular-nums shrink-0"
                                      x-text="loadingQuote ? '...' : (quote ? 'Rp ' + shippingCost.toLocaleString('id-ID') : 'Pilih tujuan')">
                                    Pilih tujuan
                                </span>
                            </div>
                            <div class="flex justify-between items-center pt-2 mt-2 border-t border-brand-gray-light/40">
                                <span class="text-lg font-bold text-brand-ink">Total Bayar</span>
                                <span class="text-2xl font-extrabold font-display text-brand-ink tabular-nums"
                                      x-text="'Rp ' + grandTotal.toLocaleString('id-ID')">
                                    Rp {{ number_format($total, 0, ',', '.') }}
                                </span>
                            </div>
                        </div>

                        <button type="submit"
                                :disabled="loadingQuote || !quote"
                                :class="(loadingQuote || !quote) ? 'opacity-60 cursor-not-allowed' : 'hover:bg-brand-ink hover:shadow-xl hover:-translate-y-1'"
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