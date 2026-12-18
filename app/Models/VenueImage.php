<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class VenueImage extends Model
{
    protected $fillable = ['venue_id', 'path', 'caption', 'sort_order'];

    public function venue(): BelongsTo
    {
        return $this->belongsTo(Venue::class);
    }

    public function url(): string
    {
        return str_starts_with($this->path, 'http') || str_starts_with($this->path, '/') ? $this->path : Storage::url($this->path);
    }
}
