<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Order;
use App\Models\Paper;

class OrderTotalService
{
    public function recalculate(Order $order): void
    {
        $order->loadMissing(['items.customItemDetail.paper']);

        $itemsTotal = (int) $order->items->sum(
            fn ($item) => $item->getRawOriginal('price_override')
                ?? $item->getRawOriginal('price_calculated')
        );

        $paperDelivery = $this->paperDeliveryCost($order);

        $order->total_calculated = $itemsTotal + $paperDelivery;
        $order->saveQuietly();

        $this->updatePaymentStatus($order);
    }

    public function paperDeliveryCost(Order $order): int
    {
        $paperIds = $order->items
            ->filter(fn ($item) => $item->type === 'custom')
            ->map(fn ($item) => $item->customItemDetail?->paper_id)
            ->filter()
            ->unique();

        return (int) $paperIds->sum(
            fn ($paperId) => Paper::find($paperId)?->getRawOriginal('delivery_cost') ?? 0
        );
    }

    public function updatePaymentStatus(Order $order): void
    {
        $paid = (int) $order->payments()->sum('amount');
        $total = (int) ($order->getRawOriginal('total_override')
            ?? $order->getRawOriginal('total_calculated'));

        $status = match (true) {
            $paid === 0 => 'unpaid',
            $paid < $total => 'partial',
            $paid === $total => 'paid',
            default => 'overpaid',
        };

        $order->payment_status = $status;
        $order->saveQuietly();
    }
}
