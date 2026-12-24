{{-- Tema Natal 2026 & Tahun Baru 2027 (non-blocking pointer-events) --}}
<div class="kaeggie-festive-bar h-1.5 w-full" aria-hidden="true"></div>

{{-- Pita Ucapan Natal & Tahun Baru --}}
<div class="relative overflow-hidden bg-gradient-to-r from-[#165b33] via-[#b8005e] to-[#008d94] text-white py-2.5 px-4 text-center shadow-sm">
    <p class="relative z-10 text-xs sm:text-sm font-bold tracking-wide flex flex-wrap items-center justify-center gap-x-2 gap-y-1">
        <span aria-hidden="true">🎄✨</span>
        <span>Selamat Natal 2026 &amp; Tahun Baru 2027!</span>
        <span class="hidden sm:inline text-white/70">•</span>
        <span class="px-2.5 py-0.5 rounded-full bg-white/20 backdrop-blur-sm text-[11px] font-extrabold uppercase tracking-wider text-amber-200">
            Holiday Season
        </span>
        <span aria-hidden="true">🎁🎆</span>
    </p>
</div>

{{-- Untaian Lampu Natal Kelap-Kelip --}}
<div class="w-full overflow-hidden h-5 flex items-start justify-around px-2 pointer-events-none select-none -mb-5 relative z-30" aria-hidden="true">
    @php
        $bulbColors = ['#ff1d90', '#00dfe6', '#fbbf24', '#10b981', '#ff1d90', '#fbbf24', '#00dfe6', '#ef4444'];
    @endphp
    @for($i = 0; $i < 24; $i++)
        @php
            $color = $bulbColors[$i % count($bulbColors)];
            $delay = number_format(($i % 6) * 0.25, 2);
        @endphp
        <span class="kaeggie-bulb w-2.5 h-3.5 rounded-b-full inline-block {{ $i >= 12 ? 'hidden sm:inline-block' : '' }}"
              style="background-color: {{ $color }}; box-shadow: 0 0 10px {{ $color }}, 0 2px 14px {{ $color }}; animation-delay: {{ $delay }}s;"></span>
    @endfor
</div>

{{-- Efek Salju Turun Lembut --}}
<div class="fixed inset-0 pointer-events-none overflow-hidden z-40" aria-hidden="true">
    @php
        $flakes = [
            ['left' => '4%',  'size' => '16px', 'dur' => '11s', 'delay' => '0s',    'drift' => '25px',  'glyph' => '❄'],
            ['left' => '12%', 'size' => '12px', 'dur' => '14s', 'delay' => '2s',    'drift' => '-20px', 'glyph' => '✦'],
            ['left' => '21%', 'size' => '20px', 'dur' => '13s', 'delay' => '1s',    'drift' => '35px',  'glyph' => '❄'],
            ['left' => '31%', 'size' => '13px', 'dur' => '16s', 'delay' => '4s',    'drift' => '-30px', 'glyph' => '❅'],
            ['left' => '42%', 'size' => '18px', 'dur' => '12s', 'delay' => '0.5s',  'drift' => '20px',  'glyph' => '❄'],
            ['left' => '52%', 'size' => '11px', 'dur' => '15s', 'delay' => '3s',    'drift' => '-25px', 'glyph' => '✧'],
            ['left' => '61%', 'size' => '22px', 'dur' => '14s', 'delay' => '1.8s',  'drift' => '30px',  'glyph' => '❄'],
            ['left' => '71%', 'size' => '14px', 'dur' => '11s', 'delay' => '5s',    'drift' => '-15px', 'glyph' => '❅'],
            ['left' => '80%', 'size' => '18px', 'dur' => '15s', 'delay' => '2.5s',  'drift' => '28px',  'glyph' => '❄'],
            ['left' => '89%', 'size' => '13px', 'dur' => '13s', 'delay' => '0.8s',  'drift' => '-32px', 'glyph' => '✦'],
            ['left' => '95%', 'size' => '16px', 'dur' => '12s', 'delay' => '3.5s',  'drift' => '-20px', 'glyph' => '❄'],
            ['left' => '26%', 'size' => '15px', 'dur' => '17s', 'delay' => '6s',    'drift' => '22px',  'glyph' => '❄'],
            ['left' => '67%', 'size' => '15px', 'dur' => '16s', 'delay' => '7s',    'drift' => '-24px', 'glyph' => '❅'],
            ['left' => '48%', 'size' => '17px', 'dur' => '18s', 'delay' => '8s',    'drift' => '26px',  'glyph' => '❄'],
        ];
    @endphp
    @foreach($flakes as $f)
        <span class="kaeggie-snowflake"
              style="left: {{ $f['left'] }}; font-size: {{ $f['size'] }}; animation-duration: {{ $f['dur'] }}; animation-delay: {{ $f['delay'] }}; --snow-drift: {{ $f['drift'] }};">
            {{ $f['glyph'] }}
        </span>
    @endforeach
</div>
