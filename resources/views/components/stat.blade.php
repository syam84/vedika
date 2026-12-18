@props(['label', 'value', 'hint' => null, 'icon' => 'sparkles', 'tone' => 'brand'])
@php
    $tones = ['brand' => 'bg-brand-50 text-brand-600', 'accent' => 'bg-accent-100 text-accent-700', 'emerald' => 'bg-emerald-50 text-emerald-600', 'rose' => 'bg-rose-50 text-rose-600', 'slate' => 'bg-slate-100 text-slate-500'];
@endphp
<div {{ $attributes->merge(['class' => 'card p-5']) }}>
    <div class="flex items-start justify-between gap-3">
        <p class="text-[13px] font-semibold text-slate-500">{{ $label }}</p>
        <span class="grid h-9 w-9 place-items-center rounded-xl {{ $tones[$tone] ?? $tones['brand'] }}"><x-icon :name="$icon" class="h-[18px] w-[18px]"/></span>
    </div>
    <p class="mt-2 font-display text-[28px] font-semibold leading-none tracking-tight text-ink">{{ $value }}</p>
    @if ($hint)<p class="mt-2 text-xs text-slate-400">{{ $hint }}</p>@endif
</div>
