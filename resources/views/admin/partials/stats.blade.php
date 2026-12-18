{{-- Stat tiles shared by the organization dashboard, venue dashboard and venue page. --}}
@php $single = $single ?? false; @endphp
<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    @unless ($single)
        <x-stat label="Venues" :value="$stats['venues']" :hint="$stats['halls'].' halls in total'" icon="building"/>
    @else
        <x-stat label="Halls" :value="$stats['halls']" hint="Each with its own calendar" icon="building"/>
    @endunless
    <x-stat label="Bookings" :value="\App\Support\Format::number($stats['bookings'])" :hint="$stats['confirmed'].' confirmed · '.$stats['upcoming_count'].' upcoming'" icon="bookings"/>
    <x-stat label="Awaiting action" :value="$stats['requests'] + $stats['pending_enquiries']" :hint="$stats['requests'].' booking requests · '.$stats['pending_enquiries'].' enquiries'" icon="inbox" tone="accent"/>
    <x-stat label="Revenue collected" :value="\App\Support\Format::inr($stats['revenue'])" :hint="'Outstanding '.\App\Support\Format::inr($stats['outstanding'])" icon="rupee" tone="emerald"/>
</div>
