<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Format extends Model
{
    use HasFactory;

    protected $fillable = [
        'name', 'width_mm', 'height_mm', 'units_per_sra3_sheet', 'is_active', 'archived_at',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'archived_at' => 'datetime',
        ];
    }

    public function customServicePrices(): HasMany
    {
        return $this->hasMany(CustomServicePrice::class);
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
