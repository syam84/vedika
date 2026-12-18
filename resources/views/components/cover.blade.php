{{-- Venue/hall photo, or an illustrated mandap placeholder in the brand palette. --}}
@props(['image' => null, 'seed' => 0, 'title' => ''])
@php
    $palettes = [['#d9edfd', '#fff1bf'], ['#e8f4fe', '#ffe592'], ['#cfe6fb', '#fff7dc'], ['#eaf5ff', '#ffe8a3'], ['#dcecfa', '#fdf3cf']];
    [$from, $to] = $palettes[abs((int) $seed) % count($palettes)];
    $gid = 'g'.substr(md5(uniqid((string) $seed, true)), 0, 8);
@endphp
<div {{ $attributes->merge(['class' => 'relative overflow-hidden bg-brand-50']) }}>
    @if ($image)
        <img src="{{ $image }}" alt="{{ $title }}" loading="lazy" class="absolute inset-0 h-full w-full object-cover">
    @else
        <svg class="absolute inset-0 h-full w-full" viewBox="0 0 400 260" preserveAspectRatio="xMidYMid slice" role="img" aria-label="{{ $title }}">
            <defs>
                <linearGradient id="{{ $gid }}" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="{{ $from }}"/><stop offset="1" stop-color="{{ $to }}"/></linearGradient>
            </defs>
            <rect width="400" height="260" fill="url(#{{ $gid }})"/>
            <circle cx="{{ 300 + ($seed % 3) * 25 }}" cy="58" r="74" fill="#ffffff" opacity=".38"/>
            <circle cx="70" cy="230" r="90" fill="#ffffff" opacity=".22"/>
            <g fill="none" stroke="#ffffff" stroke-linecap="round" stroke-linejoin="round">
                <path d="M112 232 V132 Q200 36 288 132 V232" stroke-width="10" opacity=".95"/>
                <path d="M142 232 V142 Q200 84 258 142 V232" stroke-width="4" opacity=".75"/>
                <path d="M120 118 Q200 170 280 118" stroke="#f5bd0f" stroke-width="7" stroke-dasharray="0.1 13" opacity=".9"/>
                <path d="M132 104 Q200 146 268 104" stroke="#2496e0" stroke-width="5" stroke-dasharray="0.1 12" opacity=".55"/>
            </g>
            <rect x="70" y="232" width="260" height="7" rx="3.5" fill="#ffffff" opacity=".9"/>
        </svg>
    @endif
    {{ $slot }}
</div>
