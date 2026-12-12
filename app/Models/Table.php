<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Table extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'number',
        'name',
        'capacity',
        'zone',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'capacity' => 'integer',
        ];
    }

    public function qrCode(): HasOne
    {
        return $this->hasOne(TableQrCode::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
}
