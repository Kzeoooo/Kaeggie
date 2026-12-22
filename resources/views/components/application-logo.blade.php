@props([
    'variant' => 'dark',
    'layout' => 'horizontal',
])

@php
    $variantKey = $variant === 'light' ? 'light' : 'dark';
    $layoutKey = $layout === 'stacked' ? 'stacked' : 'horizontal';
    $baseName = "logo-{$layoutKey}-{$variantKey}";
    $width = $layoutKey === 'stacked' ? 521 : 320;
    $height = $layoutKey === 'stacked' ? 320 : 89;
@endphp

<img
    src="{{ asset("images/brand/{$baseName}.png") }}"
    srcset="{{ asset("images/brand/{$baseName}.png") }} 1x, {{ asset("images/brand/{$baseName}@2x.png") }} 2x"
    width="{{ $width }}"
    height="{{ $height }}"
    alt="Kaeggie"
    {{ $attributes->merge(['class' => 'h-10 w-auto object-contain']) }}
>
