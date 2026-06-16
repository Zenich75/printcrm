<?php

declare(strict_types=1);

namespace App\Models;

use App\Casts\MoneyCast;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomServicePrice extends Model
{
    use HasFactory;

    protected $fillable = ['custom_service_id', 'pricing_model', 'format_id', 'side', 'price'];

    protected function casts(): array
    {
        return [
            'price' => MoneyCast::class,
        ];
    }

    public function customService(): BelongsTo
    {
        return $this->belongsTo(CustomService::class);
    }

    public function format(): BelongsTo
    {
        return $this->belongsTo(Format::class);
    }
}
