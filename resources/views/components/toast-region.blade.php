@php
    $initialCartAdded = session('cart_added');
@endphp

@if($initialCartAdded)
    <noscript>
        <div
            role="status"
            class="fixed top-[88px] inset-x-3 sm:inset-x-auto sm:top-24 sm:right-6 sm:w-96 z-[60] bg-white border border-brand-gray-light/40 shadow-lg rounded-2xl p-4"
        >
            <div class="flex items-start gap-3">
                @if(!empty($initialCartAdded['image_url']))
                    <img src="{{ $initialCartAdded['image_url'] }}" alt="{{ $initialCartAdded['product_name'] ?? 'Produk' }}" class="w-12 h-12 rounded-xl object-cover border border-brand-gray-light/40 shrink-0">
                @endif
                <div class="min-w-0 flex-1">
                    <p class="text-sm font-bold text-brand-ink">Ditambahkan ke keranjang</p>
                    <p class="text-sm text-brand-gray mt-0.5">
                        {{ $initialCartAdded['product_name'] ?? '' }} - {{ $initialCartAdded['variant_name'] ?? '' }} &times; {{ $initialCartAdded['qty_added'] ?? 1 }}
                    </p>
                    <div class="mt-3 flex items-center gap-2">
                        <a href="{{ route('cart.index') }}" class="inline-flex items-center justify-center min-h-[44px] px-4 rounded-xl bg-brand-pink-600 text-white text-xs font-semibold hover:bg-brand-ink transition-colors">
                            Lihat Keranjang
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </noscript>
@endif

<div
    id="kaeggie-toast-region"
    x-data
    @keydown.escape.window="$store.toast && $store.toast.dismissLatest()"
    role="region"
    aria-label="Notifikasi"
    aria-live="polite"
    data-cart-added-flash='@json($initialCartAdded)'
    class="fixed top-[88px] inset-x-3 sm:inset-x-auto sm:top-24 sm:right-6 sm:w-96 z-[60] pointer-events-none space-y-3"
>
    <template x-for="item in ($store.toast ? $store.toast.items : [])" :key="item.id">
        <div
            x-show="item.visible"
            x-transition:enter="transition ease-out duration-200 motion-reduce:transition-none"
            x-transition:enter-start="opacity-0 translate-y-2 sm:translate-y-0 sm:translate-x-4 motion-reduce:translate-x-0 motion-reduce:translate-y-0"
            x-transition:enter-end="opacity-100 translate-y-0 sm:translate-x-0"
            x-transition:leave="transition ease-in duration-200 motion-reduce:transition-none"
            x-transition:leave-start="opacity-100 translate-y-0 sm:translate-x-0"
            x-transition:leave-end="opacity-0 translate-y-2 sm:translate-y-0 sm:translate-x-4 motion-reduce:translate-x-0 motion-reduce:translate-y-0"
            @mouseenter="$store.toast.pause(item.id)"
            @mouseleave="$store.toast.resume(item.id)"
            @focusin="$store.toast.pause(item.id)"
            @focusout="$store.toast.resume(item.id)"
            :role="item.type === 'error' ? 'alert' : 'status'"
            :aria-live="item.type === 'error' ? 'assertive' : 'polite'"
            class="pointer-events-auto bg-white border border-brand-gray-light/40 shadow-lg rounded-2xl p-4 overflow-hidden"
        >
            <div class="flex items-start gap-3">
                <template x-if="item.type === 'error'">
                    <div class="w-9 h-9 rounded-full bg-red-50 text-red-700 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M5.07 19h13.86c1.54 0 2.5-1.67 1.73-3L13.73 4c-.77-1.33-2.69-1.33-3.46 0L3.34 16c-.77 1.33.19 3 1.73 3z" />
                        </svg>
                    </div>
                </template>
                <template x-if="item.type !== 'error'">
                    <div class="w-9 h-9 rounded-full bg-brand-pink-soft text-brand-pink-600 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                        </svg>
                    </div>
                </template>

                <template x-if="item.image">
                    <img
                        :src="item.image"
                        :alt="item.title || 'Produk'"
                        onerror="this.onerror=null;this.src='{{ asset('images/brand/logo-stacked-dark.png') }}';"
                        class="w-12 h-12 rounded-xl object-cover border border-brand-gray-light/40 shrink-0"
                    >
                </template>

                <div class="min-w-0 flex-1">
                    <p class="text-sm font-bold text-brand-ink leading-snug" x-text="item.title"></p>
                    <p class="text-sm text-brand-gray mt-0.5 leading-snug" x-show="item.message" x-text="item.message"></p>
                    <p class="text-xs font-semibold text-brand-ink mt-1.5" x-show="item.note" x-text="item.note"></p>

                    <div class="mt-3 flex flex-wrap items-center gap-2" x-show="item.actions && item.actions.length > 0">
                        <template x-for="(action, idx) in item.actions" :key="idx">
                            <div>
                                <template x-if="action.href">
                                    <a
                                        :href="action.href"
                                        :class="action.primary
                                            ? 'inline-flex items-center justify-center min-h-[44px] px-4 rounded-xl bg-brand-pink-600 text-white text-xs font-semibold hover:bg-brand-ink transition-colors'
                                            : 'inline-flex items-center justify-center min-h-[44px] px-3 rounded-xl text-brand-ink hover:text-brand-pink-600 text-xs font-semibold transition-colors'"
                                        x-text="action.label"
                                    ></a>
                                </template>
                                <template x-if="!action.href">
                                    <button
                                        type="button"
                                        @click="$store.toast.dismiss(item.id)"
                                        class="inline-flex items-center justify-center min-h-[44px] px-3 rounded-xl text-brand-ink hover:text-brand-pink-600 text-xs font-semibold transition-colors"
                                        x-text="action.label"
                                    ></button>
                                </template>
                            </div>
                        </template>
                    </div>
                </div>

                <button
                    type="button"
                    @click="$store.toast.dismiss(item.id)"
                    aria-label="Tutup notifikasi"
                    class="inline-flex items-center justify-center min-w-[44px] min-h-[44px] -mt-2 -mr-2 rounded-xl text-brand-gray hover:text-brand-ink transition-colors shrink-0"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </template>
</div>

<script>
(function () {
    window.updateCartBadges = function (count) {
        const prefersReducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        document.querySelectorAll('[data-cart-count]').forEach(function (el) {
            el.textContent = String(count);
            if (!prefersReducedMotion) {
                el.classList.remove('scale-125');
                void el.offsetWidth;
                el.classList.add('scale-125');
                setTimeout(function () {
                    el.classList.remove('scale-125');
                }, 300);
            }
        });
    };

    const registerToastStore = function () {
        if (!window.Alpine || window.Alpine.store('toast')) {
            return;
        }

        let seq = 0;
        const DEFAULT_DURATION = 4500;

        window.Alpine.store('toast', {
            items: [],

            show(options) {
                const opts = options || {};
                const id = ++seq;
                const toast = {
                    id: id,
                    type: opts.type || 'success',
                    title: opts.title || '',
                    message: opts.message || '',
                    note: opts.note || '',
                    image: opts.image || null,
                    actions: Array.isArray(opts.actions) ? opts.actions : [],
                    visible: true,
                    remaining: DEFAULT_DURATION,
                    startedAt: null,
                    timerId: null,
                    paused: false,
                };

                while (this.items.length >= 3) {
                    const oldest = this.items.shift();
                    if (oldest && oldest.timerId) {
                        clearTimeout(oldest.timerId);
                    }
                }

                this.items.push(toast);
                this._startTimer(toast);
                return id;
            },

            _startTimer(toast) {
                if (toast.timerId) {
                    clearTimeout(toast.timerId);
                }
                toast.paused = false;
                toast.startedAt = Date.now();
                toast.timerId = setTimeout(() => {
                    this.dismiss(toast.id);
                }, toast.remaining);
            },

            pause(id) {
                const toast = this.items.find((t) => t.id === id);
                if (!toast || toast.paused) return;
                toast.paused = true;
                if (toast.timerId) {
                    clearTimeout(toast.timerId);
                    toast.timerId = null;
                }
                if (toast.startedAt) {
                    toast.remaining = Math.max(0, toast.remaining - (Date.now() - toast.startedAt));
                }
            },

            resume(id) {
                const toast = this.items.find((t) => t.id === id);
                if (!toast || !toast.paused) return;
                this._startTimer(toast);
            },

            dismiss(id) {
                const index = this.items.findIndex((t) => t.id === id);
                if (index === -1) return;
                const toast = this.items[index];
                if (toast.timerId) {
                    clearTimeout(toast.timerId);
                }
                this.items.splice(index, 1);
            },

            dismissLatest() {
                if (this.items.length === 0) return;
                const latest = this.items[this.items.length - 1];
                this.dismiss(latest.id);
            },
        });

        const region = document.getElementById('kaeggie-toast-region');
        if (region) {
            const rawFlash = region.getAttribute('data-cart-added-flash');
            if (rawFlash && rawFlash !== 'null') {
                try {
                    const flash = JSON.parse(rawFlash);
                    if (flash && flash.product_name) {
                        window.Alpine.store('toast').show({
                            type: 'success',
                            title: 'Ditambahkan ke keranjang',
                            message: `${flash.product_name} - ${flash.variant_name} × ${flash.qty_added}`,
                            image: flash.image_url || null,
                            actions: [
                                {
                                    label: 'Lihat Keranjang',
                                    href: @json(route('cart.index')),
                                    primary: true,
                                },
                                {
                                    label: 'Lanjut Belanja',
                                    dismiss: true,
                                },
                            ],
                        });
                    }
                } catch (e) {
                    // Ignore malformed flash payload
                }
            }
        }
    };

    document.addEventListener('alpine:init', registerToastStore);
    if (window.Alpine && window.Alpine.store) {
        registerToastStore();
    }
})();
</script>
