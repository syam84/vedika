@props(['status'])
<span {{ $attributes->merge(['class' => 'chip '.$status->badge()]) }}>{{ $status->label() }}</span>
