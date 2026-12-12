<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'category_id',
        'name',
        'sku',
        'description',
        'base_price',
        'takeaway_price',
        'hpp',
        'image',
        'is_available',
        'is_sold_out',
    ];

    protected function casts(): array
    {
        return [
            'base_price' => 'decimal:2',
            'takeaway_price' => 'decimal:2',
            'hpp' => 'decimal:2',
            'is_available' => 'boolean',
            'is_sold_out' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function channels(): HasMany
    {
        return $this->hasMany(ProductChannel::class);
    }

    public function recipes(): HasMany
    {
        return $this->hasMany(Recipe::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }
}
