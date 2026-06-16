<?php

declare(strict_types=1);

namespace App\Models;

use App\Casts\MoneyCast;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CustomItemDetail extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_item_id', 'format_id', 'paper_id', 'actual_quantity', 'print_quantity',
        'units_per_sheet', 'designer_id', 'paper_delivery_cost', 'client_description',
    ];

    protected function casts(): array
    {
        return [
            'paper_delivery_cost' => MoneyCast::class,
        ];
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    public function format(): BelongsTo
    {
        return $this->belongsTo(Format::class);
    }

    public function paper(): BelongsTo
    {
        return $this->belongsTo(Paper::class);
    }

    public function designer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'designer_id');
    }

    /** Services belonging to the same order item, accessed via shared order_item_id. */
    public function customItemServices(): HasMany
    {
        return $this->hasMany(CustomItemService::class, 'order_item_id', 'order_item_id');
    }
}
