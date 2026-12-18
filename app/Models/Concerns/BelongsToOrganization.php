<?php

namespace App\Models\Concerns;

use App\Models\Organization;
use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Organization-level data isolation.
 *
 * - Global scope: when a tenant is active, every query is constrained to it.
 * - Creating: organization_id is filled from the tenant and can never point elsewhere.
 * - Updating: organization_id is immutable.
 */
trait BelongsToOrganization
{
    public static function bootBelongsToOrganization(): void
    {
        static::addGlobalScope('organization', function (Builder $builder) {
            if ($organizationId = app(TenantContext::class)->id()) {
                $builder->where($builder->getModel()->qualifyColumn('organization_id'), $organizationId);
            }
        });

        static::creating(function ($model) {
            $organizationId = app(TenantContext::class)->id();
            if ($organizationId === null) {
                return;
            }
            if (empty($model->organization_id)) {
                $model->organization_id = $organizationId;
            } elseif ((int) $model->organization_id !== $organizationId) {
                throw new LogicException('Refusing to create a record for another organization.');
            }
        });

        static::updating(function ($model) {
            if ($model->isDirty('organization_id') && $model->getOriginal('organization_id') !== null) {
                throw new LogicException('organization_id cannot be changed.');
            }
        });
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function scopeForOrganization(Builder $query, int $organizationId): Builder
    {
        return $query->where($this->qualifyColumn('organization_id'), $organizationId);
    }
}
