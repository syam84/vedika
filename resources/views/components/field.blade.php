@props(['label' => null, 'name', 'type' => 'text', 'value' => null, 'hint' => null, 'wrap' => ''])
@php
    $key = str_replace(['[', ']'], ['.', ''], $name);
    $id = $attributes->get('id', str_replace(['[', ']', '.'], '_', $name));
    $current = old($key, $value instanceof \DateTimeInterface ? $value->format($type === 'date' ? 'Y-m-d' : 'H:i') : $value);
@endphp
<div class="{{ $wrap }}">
    @if ($label)<label for="{{ $id }}" class="label">{{ $label }}@if ($attributes->has('required'))<span class="text-rose-500"> *</span>@endif</label>@endif
    <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}" @if ($type !== 'password') value="{{ $current }}" @endif
        {{ $attributes->except('id')->class(['input', 'border-rose-300 focus:border-rose-400 focus:ring-rose-100' => $errors->has($key)]) }}>
    @if ($hint)<p class="mt-1 text-xs text-slate-400">{{ $hint }}</p>@endif
    @error($key)<p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
</div>
