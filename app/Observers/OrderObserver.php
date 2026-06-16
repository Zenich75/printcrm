<?php

declare(strict_types=1);

namespace App\Observers;

use App\Models\Order;
use App\Models\OrderLog;
use Illuminate\Support\Facades\Auth;

class OrderObserver
{
    private const SKIP_FIELDS = ['updated_at', 'total_calculated', 'total_override'];

    public function updated(Order $order): void
    {
        foreach ($order->getDirty() as $field => $newValue) {
            if (in_array($field, self::SKIP_FIELDS, true)) {
                continue;
            }

            OrderLog::create([
                'order_id'      => $order->id,
                'user_id'       => Auth::id(),
                'field_changed' => $field,
                'old_value'     => (string) ($order->getOriginal($field) ?? ''),
                'new_value'     => (string) ($newValue ?? ''),
                'created_at'    => now(),
            ]);
        }
    }
}
