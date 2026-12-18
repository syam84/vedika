<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use App\Models\Concerns\ScopedToVenue;
use App\Support\Format;
use Illuminate\Database\Eloquent\Model;

class Package extends Model
{
    use BelongsToOrganization, ScopedToVenue;

    protected $fillable = ['organization_id', 'venue_id', 'name', 'description', 'price', 'price_type', 'inclusions', 'is_active'];

    protected function casts(): array
    {
        return ['price' => 'decimal:2', 'inclusions' => 'array', 'is_active' => 'boolean'];
    }

    public function amountFor(int $guests): float
    {
        return $this->price_type === 'per_guest' ? (float) $this->price * $guests : (float) $this->price;
    }

    public function priceLabel(): string
    {
        return Format::inr($this->price).($this->price_type === 'per_guest' ? ' / guest' : ' flat');
    }
}
