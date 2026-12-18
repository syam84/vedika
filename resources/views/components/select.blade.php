@props(['label' => null, 'name', 'options' => [], 'value' => null, 'placeholder' => null, 'wrap' => ''])
@php
    $key = str_replace(['[', ']'], ['.', ''], $name);
    $id = $attributes->get('id', str_replace(['[', ']', '.'], '_', $name));
    $current = old($key, $value instanceof \BackedEnum ? $value->value : $value);
@endphp
<div class="{{ $wrap }}">
    @if ($label)<label for="{{ $id }}" class="label">{{ $label }}@if ($attributes->has('required'))<span class="text-rose-500"> *</span>@endif</label>@endif
    <select id="{{ $id }}" name="{{ $name }}" {{ $attributes->except('id')->class(['input pr-9', 'border-rose-300' => $errors->has($key)]) }}>
        @if ($placeholder !== null)<option value="">{{ $placeholder }}</option>@endif
        @foreach ($options as $optionValue => $optionLabel)
            <option value="{{ $optionValue }}" @selected((string) $current === (string) $optionValue)>{{ $optionLabel }}</option>
        @endforeach
        {{ $slot }}
    </select>
    @error($key)<p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
</div>
