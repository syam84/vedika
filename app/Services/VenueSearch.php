<?php

namespace App\Services;

use App\Models\Venue;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/** Public venue discovery: location + date + guests + space type → venues with matching halls. */
class VenueSearch
{
    public function __construct(private readonly AvailabilityService $availability)
    {
    }

    public function search(array $filters): Collection
    {
        $location = trim((string) ($filters['location'] ?? ''));
        $guests = (int) ($filters['guests'] ?? 0);
        $type = $filters['type'] ?? null;
        $date = $filters['date'] ?? null;

        $hallFilter = function ($q) use ($guests, $type) {
            $q->where('halls.status', 'active')
                ->when($guests > 0, fn ($q) => $q->where('max_capacity', '>=', $guests)->where('min_guests', '<=', $guests))
                ->when($type, fn ($q) => $q->where('space_type', $type));
        };

        $venues = Venue::query()
            ->active()
            ->whereHas('organization', fn ($q) => $q->where('status', 'active'))
            ->when($location !== '', fn ($q) => $q->where(function ($q) use ($location) {
                $like = '%'.$location.'%';
                $q->where('city', 'like', $like)->orWhere('name', 'like', $like)
                    ->orWhere('address', 'like', $like)->orWhere('state', 'like', $like);
            }))
            ->whereHas('halls', $hallFilter)
            ->with(['images', 'halls' => $hallFilter, 'halls.images'])
            ->orderBy('name')
            ->get();

        if (! $date) {
            return $venues;
        }

        $day = Carbon::parse($date);

        return $venues->each(function (Venue $venue) use ($day) {
            $halls = $venue->halls->each(function ($hall) use ($day) {
                $sessions = $this->availability->sessionsFor($hall, $day);
                $hall->availabilityForDate = [
                    'sessions' => $sessions,
                    'status' => $this->availability->dayStatus($sessions),
                ];
            })->filter(fn ($hall) => $hall->availabilityForDate['status'] !== 'booked')->values();

            $venue->setRelation('halls', $halls);
        })->filter(fn (Venue $v) => $v->halls->isNotEmpty())->values();
    }

    /** @return array<int,string> */
    public function cities(): array
    {
        return Venue::query()->active()->distinct()->orderBy('city')->pluck('city')->all();
    }
}
