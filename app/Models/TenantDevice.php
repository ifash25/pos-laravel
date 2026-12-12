<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class TenantDevice extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'device_token',
        'device_name',
        'user_agent',
        'last_active_at',
    ];

    protected function casts(): array
    {
        return [
            'last_active_at' => 'datetime',
        ];
    }
}
