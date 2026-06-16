<?php

declare(strict_types=1);

namespace App\Models;

use App\Casts\MoneyCast;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Order extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'number', 'manager_id', 'client_id', 'status', 'payment_status',
        'total_calculated', 'total_override', 'delivery_type', 'ttn',
        'client_description', 'internal_notes', 'deadline',
    ];

    protected function casts(): array
    {
        return [
            'total_calculated' => MoneyCast::class,
            'total_override' => MoneyCast::class,
            'deadline' => 'date',
            'deleted_at' => 'datetime',
        ];
    }

    public function getEffectiveTotalAttribute(): ?int
    {
        return $this->getRawOriginal('total_override')
            ?? $this->getRawOriginal('total_calculated');
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_id');
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class)->orderBy('sort_order');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function logs(): HasMany
    {
        return $this->hasMany(OrderLog::class)->latest('created_at');
    }

    public function scopeForUser(Builder $query, User $user): Builder
    {
        if ($user->role === 'designer') {
            return $query->whereHas('items.customItemDetail', function (Builder $q) use ($user) {
                $q->where('designer_id', $user->id);
            });
        }

        return $query;
    }
}
