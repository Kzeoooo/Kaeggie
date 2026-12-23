<div class="flex flex-wrap items-center gap-2 border-b border-stone-200 pb-4">
    <a href="{{ route('admin.shipping.rates.index') }}"
       class="px-4 py-2 rounded-2xl text-sm font-semibold transition-colors {{ request()->routeIs('admin.shipping.rates.*') ? 'bg-brand-pink-600 text-white shadow-sm' : 'bg-white border border-stone-300 text-brand-ink hover:border-brand-pink' }}">
        Tarif per Provinsi
    </a>
    <a href="{{ route('admin.shipping.settings.edit') }}"
       class="px-4 py-2 rounded-2xl text-sm font-semibold transition-colors {{ request()->routeIs('admin.shipping.settings.*') ? 'bg-brand-pink-600 text-white shadow-sm' : 'bg-white border border-stone-300 text-brand-ink hover:border-brand-pink' }}">
        Pengaturan
    </a>
    <a href="{{ route('admin.shipping.test') }}"
       class="px-4 py-2 rounded-2xl text-sm font-semibold transition-colors {{ request()->routeIs('admin.shipping.test') ? 'bg-brand-pink-600 text-white shadow-sm' : 'bg-white border border-stone-300 text-brand-ink hover:border-brand-pink' }}">
        Uji Ongkir
    </a>
</div>
