<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CustomService extends Model
{
    use HasFactory;

    protected $fillable = [
        'name', 'pricing_model', 'is_default', 'include_in_description', 'is_active', 'archived_at',
    ];

    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
            'include_in_description' => 'boolean',
            'is_active' => 'boolean',
            'archived_at' => 'datetime',
        ];
    }

    public function prices(): HasMany
    {
        return $this->hasMany(CustomServicePrice::class);
    }

    public function customItemServices(): HasMany
    {
        return $this->hasMany(CustomItemService::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('archived_at');
    }

    public function scopeDefault(Builder $query): Builder
    {
        return $query->where('is_default', true);
    }
}
