<?php

declare(strict_types=1);

namespace App\Models;

use App\Casts\MoneyCast;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class OrderItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id', 'type', 'product_id', 'template_service_id', 'name_snapshot',
        'quantity', 'price_calculated', 'price_override', 'is_archived_snapshot', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'price_calculated' => MoneyCast::class,
            'price_override' => MoneyCast::class,
            'is_archived_snapshot' => 'boolean',
        ];
    }

    public function getEffectivePriceAttribute(): int
    {
        return $this->getRawOriginal('price_override')
            ?? $this->getRawOriginal('price_calculated');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function templateService(): BelongsTo
    {
        return $this->belongsTo(TemplateService::class);
    }

    public function customItemDetail(): HasOne
    {
        return $this->hasOne(CustomItemDetail::class);
    }

    public function customItemServices(): HasMany
    {
        return $this->hasMany(CustomItemService::class);
    }

    public function designFiles(): HasMany
    {
        return $this->hasMany(DesignFile::class);
    }
}
