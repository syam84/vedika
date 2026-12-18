@props(['label' => null, 'name', 'value' => null, 'rows' => 3, 'wrap' => ''])
@php $key = str_replace(['[', ']'], ['.', ''], $name); $id = $attributes->get('id', $name); @endphp
<div class="{{ $wrap }}">
    @if ($label)<label for="{{ $id }}" class="label">{{ $label }}</label>@endif
    <textarea id="{{ $id }}" name="{{ $name }}" rows="{{ $rows }}" {{ $attributes->except('id')->class(['input', 'border-rose-300' => $errors->has($key)]) }}>{{ old($key, $value) }}</textarea>
    @error($key)<p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
</div>
