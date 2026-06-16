<?php

declare(strict_types=1);

namespace App\Models;

use App\Casts\MoneyCast;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Paper extends Model
{
    use HasFactory;

    protected $fillable = [
        'name', 'weight_gsm', 'price_per_sheet', 'delivery_cost', 'is_active', 'archived_at',
    ];

    protected function casts(): array
    {
        return [
            'price_per_sheet' => MoneyCast::class,
            'delivery_cost' => MoneyCast::class,
            'is_active' => 'boolean',
            'archived_at' => 'datetime',
        ];
    }

    public function customItemDetails(): HasMany
    {
        return $this->hasMany(CustomItemDetail::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('archived_at');
    }
}
