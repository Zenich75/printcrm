<?php

declare(strict_types=1);

namespace App\Models;

use App\Casts\MoneyCast;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomItemService extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_item_id', 'custom_service_id', 'service_name_snapshot',
        'pricing_model_snapshot', 'price_snapshot', 'manual_quantity',
        'calculated_cost', 'include_in_description',
    ];

    protected function casts(): array
    {
        return [
            'price_snapshot' => MoneyCast::class,
            'calculated_cost' => MoneyCast::class,
            'include_in_description' => 'boolean',
        ];
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    public function customService(): BelongsTo
    {
        return $this->belongsTo(CustomService::class);
    }
}
