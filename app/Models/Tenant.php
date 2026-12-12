<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tenant extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'owner_name',
        'owner_email',
        'owner_phone',
        'address',
        'plan_id',
        'subscription_status',
        'trial_ends_at',
        'subscription_ends_at',
        'tax_rate',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'trial_ends_at' => 'datetime',
            'subscription_ends_at' => 'datetime',
            'tax_rate' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPlan::class, 'plan_id');
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function isSubscriptionValid(): bool
    {
        if (! $this->is_active) {
            return false;
        }

        if ($this->subscription_status === 'trial') {
            return $this->trial_ends_at === null || $this->trial_ends_at->isFuture();
        }

        if ($this->subscription_status === 'active') {
            return $this->subscription_ends_at === null || $this->subscription_ends_at->isFuture();
        }

        return false;
    }

    public function hasFeature(string $feature): bool
    {
        if (! $this->isSubscriptionValid() || ! $this->plan) {
            return false;
        }

        return $this->plan->hasFeature($feature);
    }
}
