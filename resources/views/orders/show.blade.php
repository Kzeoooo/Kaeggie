@extends('layouts.app')

@section('content')
@php
    $paymentStatus = $order->payment_status ?? 'pending';
    $paymentMethod = $order->payment_method;
    $statusLabels = [
        'pending' => 'Menunggu Pembayaran',
        'paid' => 'Lunas',
        'expired' => 'Kedaluwarsa',
        'failed' => 'Gagal',
    ];
    $statusClasses = [
        'pending' => 'bg-amber-100 text-amber-800 border border-amber-200',
        'paid' => 'bg-teal-100 text-theme-dark border border-teal-200',
        'expired' => 'bg-gray-100 text-gray-600 border border-gray-200',
        'failed' => 'bg-red-100 text-red-700 border border-red-200',
    ];
    $bankNames = [
        'bca_va' => 'BCA Virtual Account',
        'bni_va' => 'BNI Virtual Account',
        'bri_va' => 'BRI Virtual Account',
        'mandiri_bill' => 'Mandiri Bill Payment',
        'qris' => 'QRIS',
    ];
@endphp

<div class="max-w-4xl mx-auto py-10 px-4">

    <a href="{{ route('orders.index') }}" class="inline-flex items-center text-gray-500 hover:text-theme-dark mb-6 transition-colors">
        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
        Kembali ke List Order
    </a>

    @if(session('success'))
        <div class="mb-6 bg-theme-main/15 border border-theme-main/30 text-theme-dark px-5 py-4 rounded-2xl flex items-center gap-3">
            <svg class="w-5 h-5 text-theme-main shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
            <span class="font-medium">{{ session('success') }}</span>
        </div>
    @endif

    @if(session('status'))
        <div class="mb-6 bg-teal-50 border border-theme-soft text-theme-dark px-5 py-4 rounded-2xl text-sm font-medium">
            {{ session('status') }}
        </div>
    @endif

    @if($errors->any())
        <div class="mb-6 bg-red-50 border border-red-200 text-red-700 px-5 py-4 rounded-2xl text-sm font-medium">
            {{ $errors->first() }}
        </div>
    @endif

    <div class="bg-white shadow-lg rounded-2xl overflow-hidden border border-theme-soft">

        <div class="bg-theme-bg/70 p-6 border-b border-theme-soft flex flex-col md:flex-row justify-between md:items-center gap-4">
            <div>
                <h1 class="text-2xl font-bold text-theme-dark">Order Receipt</h1>
                <p class="text-theme-main font-mono text-sm tracking-wide">#{{ $order->number }}</p>
                @if($order->payment_reference)
                    <p class="text-xs text-gray-400 mt-1">Ref: {{ $order->payment_reference }}</p>
                @endif
            </div>
            <div class="text-left md:text-right">
                <span id="payment-status-badge" class="inline-block px-4 py-1.5 text-sm font-bold rounded-full {{ $statusClasses[$paymentStatus] ?? $statusClasses['pending'] }}">
                    {{ $statusLabels[$paymentStatus] ?? 'Menunggu Pembayaran' }}
                </span>
            </div>
        </div>

        {{-- PAYMENT SECTION --}}
        @if($paymentMethod)
            <div class="p-6 border-b border-theme-soft bg-theme-bg/30">

                {{-- Paid State --}}
                <div id="payment-paid-box" class="{{ $paymentStatus === 'paid' ? '' : 'hidden' }} bg-white border border-teal-200 rounded-2xl p-6 text-center shadow-sm">
                    <div class="w-14 h-14 mx-auto mb-3 rounded-full bg-teal-100 text-theme-main flex items-center justify-center">
                        <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>
                    </div>
                    <h2 class="text-xl font-black text-theme-dark">Pembayaran Berhasil</h2>
                    <p class="text-sm text-gray-500 mt-1">
                        Terima kasih! Pembayaran Anda melalui <span class="font-semibold text-theme-dark">{{ $bankNames[$paymentMethod] ?? strtoupper($paymentMethod) }}</span> telah kami terima.
                    </p>
                    <p id="paid-at-text" class="text-xs text-gray-400 mt-2">
                        @if($order->paid_at)
                            Dibayar pada {{ $order->paid_at->format('d M Y, H:i') }} WIB
                        @endif
                    </p>
                </div>

                {{-- Expired / Failed State --}}
                <div id="payment-failed-box" class="{{ in_array($paymentStatus, ['expired', 'failed'], true) ? '' : 'hidden' }} bg-white border border-red-200 rounded-2xl p-6 text-center shadow-sm">
                    <h2 class="text-lg font-bold text-red-700">
                        {{ $paymentStatus === 'expired' ? 'Waktu Pembayaran Telah Berakhir' : 'Pembayaran Gagal' }}
                    </h2>
                    <p class="text-sm text-gray-500 mt-1">Silakan buat pesanan baru untuk melakukan pembayaran ulang.</p>
                </div>

                {{-- Pending State --}}
                @if($paymentStatus === 'pending')
                    <div id="payment-pending-box" class="bg-white border border-theme-soft rounded-2xl p-6 shadow-sm">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-4 mb-5 border-b border-theme-soft">
                            <div>
                                <p class="text-xs font-bold uppercase tracking-wider text-theme-main">Instruksi Pembayaran</p>
                                <h2 class="text-lg font-bold text-theme-dark">{{ $bankNames[$paymentMethod] ?? strtoupper($paymentMethod) }}</h2>
                            </div>
                            <div class="sm:text-right">
                                <p class="text-xs text-gray-400">Total Pembayaran</p>
                                <p class="text-xl font-black text-theme-dark">Rp {{ number_format($order->total, 0, ',', '.') }}</p>
                            </div>
                        </div>

                        @if($paymentMethod === 'qris')
                            <div class="flex flex-col items-center text-center space-y-4">
                                @if($order->qris_url && \Illuminate\Support\Str::startsWith($order->qris_url, ['http://', 'https://']))
                                    <div class="p-4 bg-white border-2 border-theme-soft rounded-2xl shadow-sm">
                                        <img src="{{ $order->qris_url }}" alt="QRIS Kaeggie" class="w-56 h-56 object-contain">
                                    </div>
                                @elseif($order->qris_url)
                                    <div class="w-full max-w-md p-4 bg-theme-bg rounded-xl border border-theme-soft text-left">
                                        <p class="text-xs font-bold text-theme-dark mb-2">QR String (Fallback):</p>
                                        <p class="text-xs font-mono break-all text-gray-600 bg-white p-3 rounded-lg border border-theme-soft" id="qris-string-value">{{ $order->qris_url }}</p>
                                        <button type="button" onclick="copyText('qris-string-value', this)" class="mt-3 px-4 py-1.5 text-xs font-bold bg-theme-dark text-white rounded-lg hover:bg-theme-main transition-colors">
                                            Salin QR String
                                        </button>
                                    </div>
                                @else
                                    <p class="text-sm text-gray-500">Kode QRIS sedang disiapkan.</p>
                                @endif

                                <p class="text-sm text-gray-600 max-w-md">
                                    Scan kode QR di atas menggunakan aplikasi e-wallet (GoPay, OVO, DANA, ShopeePay) atau mobile banking yang mendukung QRIS.
                                </p>
                            </div>
                        @elseif(in_array($paymentMethod, ['bca_va', 'bni_va', 'bri_va'], true))
                            <div class="space-y-4">
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 p-4 bg-theme-bg rounded-xl border border-theme-soft">
                                    <div>
                                        <p class="text-xs text-gray-500 uppercase tracking-wider font-semibold">Nomor Virtual Account ({{ strtoupper(str_replace('_va', '', $paymentMethod)) }})</p>
                                        <p id="va-number-value" class="text-2xl font-mono font-black text-theme-dark tracking-wider mt-1">{{ $order->va_number }}</p>
                                    </div>
                                    <button type="button" onclick="copyText('va-number-value', this)" class="px-4 py-2 bg-theme-dark text-white text-sm font-bold rounded-xl hover:bg-theme-main transition-colors shrink-0">
                                        Salin Nomor
                                    </button>
                                </div>
                                <ol class="text-sm text-gray-600 list-decimal list-inside space-y-1">
                                    <li>Buka aplikasi mobile banking atau ATM {{ strtoupper(str_replace('_va', '', $paymentMethod)) }}.</li>
                                    <li>Pilih menu <strong>Transfer &rarr; Virtual Account</strong>.</li>
                                    <li>Masukkan nomor Virtual Account di atas dan pastikan nominal sesuai (<strong>Rp {{ number_format($order->total, 0, ',', '.') }}</strong>).</li>
                                    <li>Konfirmasi transaksi hingga selesai. Status akan terbarui otomatis.</li>
                                </ol>
                            </div>
                        @elseif($paymentMethod === 'mandiri_bill')
                            <div class="space-y-4">
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div class="p-4 bg-theme-bg rounded-xl border border-theme-soft flex items-center justify-between gap-3">
                                        <div>
                                            <p class="text-xs text-gray-500 uppercase tracking-wider font-semibold">Kode Perusahaan</p>
                                            <p id="biller-code-value" class="text-xl font-mono font-black text-theme-dark mt-1">{{ $order->biller_code }}</p>
                                        </div>
                                        <button type="button" onclick="copyText('biller-code-value', this)" class="px-3 py-2 bg-theme-dark text-white text-xs font-bold rounded-lg hover:bg-theme-main transition-colors shrink-0">
                                            Salin
                                        </button>
                                    </div>
                                    <div class="p-4 bg-theme-bg rounded-xl border border-theme-soft flex items-center justify-between gap-3">
                                        <div>
                                            <p class="text-xs text-gray-500 uppercase tracking-wider font-semibold">Nomor Pembayaran</p>
                                            <p id="bill-key-value" class="text-xl font-mono font-black text-theme-dark mt-1">{{ $order->va_number }}</p>
                                        </div>
                                        <button type="button" onclick="copyText('bill-key-value', this)" class="px-3 py-2 bg-theme-dark text-white text-xs font-bold rounded-lg hover:bg-theme-main transition-colors shrink-0">
                                            Salin
                                        </button>
                                    </div>
                                </div>
                                <ol class="text-sm text-gray-600 list-decimal list-inside space-y-1">
                                    <li>Buka aplikasi <strong>Livin’ by Mandiri</strong> atau ATM Mandiri.</li>
                                    <li>Pilih menu <strong>Bayar &rarr; Multipayment</strong>.</li>
                                    <li>Masukkan <strong>Kode Perusahaan</strong> dan <strong>Nomor Pembayaran</strong> di atas, lalu konfirmasi pembayaran.</li>
                                </ol>
                            </div>
                        @endif

                        <div class="mt-6 pt-5 border-t border-dashed border-theme-soft space-y-5">
                            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-2 text-xs text-gray-500">
                                <div>
                                    @if($order->expires_at)
                                        Batas waktu bayar: <strong class="text-theme-dark">{{ $order->expires_at->format('d M Y, H:i') }} WIB</strong>
                                    @else
                                        Silakan selesaikan pembayaran sebelum batas waktu berakhir.
                                    @endif
                                </div>
                                <span id="polling-indicator" class="inline-flex items-center gap-1.5 text-theme-main font-medium">
                                    <span class="w-2 h-2 rounded-full bg-theme-main animate-ping"></span>
                                    Memeriksa status pembayaran otomatis...
                                </span>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <button type="button" id="toggle-change-method-btn"
                                    class="w-full py-3 px-4 bg-white border border-theme-soft text-theme-dark font-bold rounded-xl hover:bg-theme-bg transition-colors text-sm text-center">
                                    Ubah Metode Pembayaran
                                </button>
                                <a href="{{ url('/') }}" id="back-home-btn"
                                    class="w-full py-3 px-4 bg-white border border-theme-soft text-gray-600 font-semibold rounded-xl hover:text-theme-dark hover:bg-theme-bg transition-colors text-sm text-center">
                                    &larr; Kembali ke Beranda
                                </a>
                            </div>

                            <div id="change-method-panel" class="hidden pt-4 border-t border-theme-soft">
                                <h3 class="text-sm font-bold text-theme-dark mb-1">Pilih Metode Pembayaran Baru</h3>
                                <p class="text-xs text-gray-500 mb-4">Nomor pembayaran baru akan dibuat sesuai metode yang Anda pilih.</p>
                                <form method="POST" action="{{ route('orders.changePaymentMethod', $order) }}" class="space-y-4">
                                    @csrf
                                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                                        @foreach($bankNames as $methodKey => $methodLabel)
                                            <label class="cursor-pointer block">
                                                <input type="radio"
                                                       name="payment_method"
                                                       value="{{ $methodKey }}"
                                                       class="peer sr-only"
                                                       {{ $paymentMethod === $methodKey ? 'checked' : '' }}
                                                       required>
                                                <div class="rounded-xl border border-theme-soft bg-theme-bg/40 px-4 py-3 text-xs font-bold text-theme-dark transition-all hover:bg-white peer-checked:border-theme-main peer-checked:bg-theme-main/15">
                                                    {{ $methodLabel }}
                                                </div>
                                            </label>
                                        @endforeach
                                    </div>
                                    <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                                        <button type="submit" id="submit-change-method-btn" class="px-5 py-2.5 bg-theme-dark text-white text-xs font-bold rounded-xl hover:bg-theme-main transition-colors">
                                            Ganti Metode &amp; Bayar
                                        </button>
                                        <button type="button" id="cancel-change-method-btn" class="px-4 py-2.5 text-xs font-semibold text-gray-500 hover:text-theme-dark">
                                            Batal
                                        </button>
                                    </div>
                                </form>
                            </div>

                            <button type="button" id="check-payment-btn"
                                class="w-full py-4 px-6 bg-theme-dark text-white font-bold text-sm sm:text-base rounded-2xl shadow-md hover:bg-theme-main transition-all flex items-center justify-center gap-2">
                                Cek Status Pembayaran
                            </button>
                        </div>
                    </div>
                @endif
            </div>
        @endif

        <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-8 text-sm text-gray-600">
            <div>
                <h3 class="font-bold text-theme-dark mb-2 uppercase text-xs tracking-wider">Detail Pesanan</h3>
                <p class="mb-1"><span class="w-24 inline-block text-gray-400">Tanggal:</span> {{ $order->created_at->format('d M Y, H:i') }}</p>
                @if($order->phone)
                <p class="mb-1"><span class="w-24 inline-block text-gray-400">No. HP:</span> {{ $order->phone }}</p>
                @endif
            </div>
            <div>
                <h3 class="font-bold text-theme-dark mb-2 uppercase text-xs tracking-wider">Alamat Pengiriman</h3>
                <p class="font-medium text-gray-800">{{ $order->recipient_name }}</p>
                <p class="mt-1 leading-relaxed">{{ $order->address }}</p>
            </div>
        </div>

        <div class="px-6 pb-6">
            <div class="overflow-hidden border border-theme-soft rounded-lg">
                <table class="w-full text-sm text-left">
                    <thead class="bg-theme-main text-white uppercase text-xs tracking-wider font-semibold">
                        <tr>
                            <th class="px-4 py-3">Produk</th>
                            <th class="px-4 py-3 text-right">Harga</th>
                            <th class="px-4 py-3 text-center">Qty</th>
                            <th class="px-4 py-3 text-right">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($order->items as $item)
                        <tr class="hover:bg-theme-bg/30 transition-colors">
                            <td class="px-4 py-3 font-medium text-gray-800">{{ $item->product->name }}</td>
                            <td class="px-4 py-3 text-right text-gray-500">Rp {{ number_format($item->price, 0, ',', '.') }}</td>
                            <td class="px-4 py-3 text-center text-gray-500">{{ $item->quantity }}</td>
                            <td class="px-4 py-3 text-right font-medium text-theme-dark">Rp {{ number_format($item->price * $item->quantity, 0, ',', '.') }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-gray-50">
                        <tr>
                            <td colspan="3" class="px-4 py-4 text-right font-bold text-gray-600 uppercase text-xs tracking-wider">Total Pembayaran</td>
                            <td class="px-4 py-4 text-right text-lg font-bold text-theme-dark">
                                Rp {{ number_format($order->total, 0, ',', '.') }}
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        {{-- ULASAN & RATING PRODUK DARI MY ORDERS --}}
        <div id="review-section" class="px-6 pb-6 pt-2 border-t border-theme-soft">
            @if($order->status === 'delivered')
                <div class="mt-4">
                    <h2 class="text-lg font-black text-theme-dark mb-1">Ulasan &amp; Rating Produk</h2>
                    <p class="text-xs text-gray-500 mb-4">Pesanan Anda telah sampai! Bagikan ulasan untuk produk yang Anda terima.</p>

                    <div class="space-y-4">
                        @foreach($order->items as $item)
                            @php
                                $existingRating = ($userRatings ?? collect())->get($item->product_id);
                            @endphp
                            <div class="p-4 sm:p-5 rounded-2xl border border-theme-soft bg-theme-bg/30">
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-3">
                                    <span class="font-bold text-theme-dark">{{ $item->product->name }}</span>
                                    @if($existingRating)
                                        <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-bold bg-teal-50 text-theme-dark border border-theme-soft">
                                            ✓ Sudah Diulas ({{ $existingRating->rating }}/5)
                                        </span>
                                    @endif
                                </div>

                                @if($existingRating)
                                    <div class="text-yellow-400 text-sm font-bold mb-1">
                                        {{ str_repeat('★', (int) $existingRating->rating) }}{{ str_repeat('☆', 5 - (int) $existingRating->rating) }}
                                    </div>
                                    @if($existingRating->comment)
                                        <p class="text-sm text-gray-600">{{ $existingRating->comment }}</p>
                                    @endif
                                @else
                                    <form action="{{ route('products.ratings.store', $item->product->slug) }}" method="POST" class="space-y-3">
                                        @csrf
                                        <input type="hidden" name="order_id" value="{{ $order->id }}">
                                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                            <div>
                                                <label class="block text-xs font-bold text-theme-dark mb-1">Rating</label>
                                                <select name="rating" required class="w-full rounded-xl border-theme-soft focus:border-theme-main focus:ring-theme-main bg-white text-sm">
                                                    <option value="5">★★★★★ (5)</option>
                                                    <option value="4">★★★★☆ (4)</option>
                                                    <option value="3">★★★☆☆ (3)</option>
                                                    <option value="2">★★☆☆☆ (2)</option>
                                                    <option value="1">★☆☆☆☆ (1)</option>
                                                </select>
                                            </div>
                                            <div class="sm:col-span-2">
                                                <label class="block text-xs font-bold text-theme-dark mb-1">Komentar (Opsional)</label>
                                                <input type="text" name="comment" maxlength="1000" placeholder="Ceritakan pengalaman si kecil menggunakan produk ini..." class="w-full rounded-xl border-theme-soft focus:border-theme-main focus:ring-theme-main bg-white text-sm">
                                            </div>
                                        </div>
                                        <button type="submit" class="px-5 py-2.5 bg-theme-dark text-white text-xs font-bold rounded-xl hover:bg-theme-main transition-colors">
                                            Kirim Rating
                                        </button>
                                    </form>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            @else
                <p class="mt-4 text-xs text-gray-500">
                    Fitur ulasan &amp; rating akan terbuka otomatis setelah pesanan berstatus <strong>sampai / selesai (delivered)</strong>.
                </p>
            @endif
        </div>

    </div>
</div>

<script>
    function copyText(elementId, buttonEl) {
        const el = document.getElementById(elementId);
        if (!el) return;
        const text = el.innerText.trim();
        if (!text) return;

        navigator.clipboard.writeText(text).then(() => {
            const original = buttonEl.innerText;
            buttonEl.innerText = 'Tersalin!';
            setTimeout(() => {
                buttonEl.innerText = original;
            }, 2000);
        });
    }

    @if($paymentStatus === 'pending' && $paymentMethod)
    (function () {
        const statusUrl = @json(route('orders.paymentStatus', $order));
        const badge = document.getElementById('payment-status-badge');
        const pendingBox = document.getElementById('payment-pending-box');
        const paidBox = document.getElementById('payment-paid-box');
        const failedBox = document.getElementById('payment-failed-box');
        const paidAtText = document.getElementById('paid-at-text');
        const checkBtn = document.getElementById('check-payment-btn');
        const pollingIndicator = document.getElementById('polling-indicator');
        const toggleChangeMethodBtn = document.getElementById('toggle-change-method-btn');
        const cancelChangeMethodBtn = document.getElementById('cancel-change-method-btn');
        const submitChangeMethodBtn = document.getElementById('submit-change-method-btn');
        const backHomeBtn = document.getElementById('back-home-btn');
        const changeMethodPanel = document.getElementById('change-method-panel');

        let isManualChecking = false;

        function setManualLoadingState(loading) {
            isManualChecking = loading;

            if (checkBtn) {
                checkBtn.disabled = loading;
                checkBtn.innerText = loading ? 'Memeriksa Status Pembayaran...' : 'Cek Status Pembayaran';
                checkBtn.classList.toggle('opacity-75', loading);
                checkBtn.classList.toggle('cursor-not-allowed', loading);
            }

            if (toggleChangeMethodBtn) {
                toggleChangeMethodBtn.disabled = loading;
                toggleChangeMethodBtn.classList.toggle('opacity-50', loading);
                toggleChangeMethodBtn.classList.toggle('pointer-events-none', loading);
                toggleChangeMethodBtn.classList.toggle('cursor-not-allowed', loading);
            }

            if (submitChangeMethodBtn) {
                submitChangeMethodBtn.disabled = loading;
                submitChangeMethodBtn.classList.toggle('opacity-50', loading);
                submitChangeMethodBtn.classList.toggle('cursor-not-allowed', loading);
            }

            if (backHomeBtn) {
                backHomeBtn.setAttribute('aria-disabled', loading ? 'true' : 'false');
                backHomeBtn.classList.toggle('opacity-50', loading);
                backHomeBtn.classList.toggle('pointer-events-none', loading);
                backHomeBtn.classList.toggle('cursor-not-allowed', loading);
            }
        }

        if (backHomeBtn) {
            backHomeBtn.addEventListener('click', (e) => {
                if (isManualChecking) {
                    e.preventDefault();
                }
            });
        }

        if (toggleChangeMethodBtn && changeMethodPanel) {
            toggleChangeMethodBtn.addEventListener('click', () => {
                if (isManualChecking) return;
                changeMethodPanel.classList.toggle('hidden');
            });
        }
        if (cancelChangeMethodBtn && changeMethodPanel) {
            cancelChangeMethodBtn.addEventListener('click', () => {
                changeMethodPanel.classList.add('hidden');
            });
        }

        let intervalId = null;

        async function checkPaymentStatus(isManual = false) {
            if (isManual) {
                setManualLoadingState(true);
            }

            try {
                const res = await fetch(statusUrl, {
                    headers: { 'Accept': 'application/json' },
                    credentials: 'same-origin'
                });
                if (!res.ok) return;

                const data = await res.json();
                if (data.payment_status === 'paid') {
                    if (intervalId) clearInterval(intervalId);
                    if (badge) {
                        badge.textContent = 'Lunas';
                        badge.className = 'inline-block px-4 py-1.5 text-sm font-bold rounded-full bg-teal-100 text-theme-dark border border-teal-200';
                    }
                    if (pendingBox) pendingBox.classList.add('hidden');
                    if (paidBox) paidBox.classList.remove('hidden');
                    if (paidAtText && data.paid_at) {
                        paidAtText.textContent = 'Pembayaran terkonfirmasi otomatis.';
                    }
                } else if (data.payment_status === 'expired' || data.payment_status === 'failed') {
                    if (intervalId) clearInterval(intervalId);
                    if (badge) {
                        badge.textContent = data.payment_status === 'expired' ? 'Kedaluwarsa' : 'Gagal';
                        badge.className = 'inline-block px-4 py-1.5 text-sm font-bold rounded-full bg-red-100 text-red-700 border border-red-200';
                    }
                    if (pendingBox) pendingBox.classList.add('hidden');
                    if (failedBox) failedBox.classList.remove('hidden');
                } else if (isManual && pollingIndicator) {
                    pollingIndicator.textContent = 'Masih menunggu pembayaran...';
                }
            } catch (err) {
                // Abaikan error jaringan sementara dan coba lagi pada interval berikutnya
            } finally {
                if (isManual) {
                    setManualLoadingState(false);
                }
            }
        }

        if (checkBtn) {
            checkBtn.addEventListener('click', () => checkPaymentStatus(true));
        }

        intervalId = setInterval(() => checkPaymentStatus(false), 4000);
    })();
    @endif
</script>
@endsection
