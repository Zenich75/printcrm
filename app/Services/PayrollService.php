<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\DesignerPayroll;
use App\Models\Order;

class PayrollService
{
    public function recordForOrder(Order $order): void
    {
        $order->loadMissing('items.customItemDetail.designer');

        $period = now()->format('Y-m');
        $rateKopecks = (int) ((float) config('app.designer_rate_per_item', 0) * 100);

        $order->items
            ->filter(fn ($item) => $item->customItemDetail?->designer_id !== null)
            ->each(function ($item) use ($period, $rateKopecks): void {
                DesignerPayroll::firstOrCreate(
                    [
                        'designer_id' => $item->customItemDetail->designer_id,
                        'order_item_id' => $item->id,
                    ],
                    ['amount' => $rateKopecks, 'period' => $period]
                );
            });
    }
}
