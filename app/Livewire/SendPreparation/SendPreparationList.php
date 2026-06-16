<?php

declare(strict_types=1);

namespace App\Livewire\SendPreparation;

use App\Models\Order;
use App\Services\PayrollService;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Livewire\Component;

class SendPreparationList extends Component
{
    public string $deliveryTypeFilter = '';

    public string $deadlineTo = '';

    public function updateTtn(int $orderId, string $ttn): void
    {
        $order = Order::findOrFail($orderId);
        $this->authorize('update', $order);
        $order->update(['ttn' => $ttn]);
    }

    public function markSent(int $orderId): void
    {
        $order = Order::findOrFail($orderId);
        $this->authorize('advanceStatus', [$order, 'sent']);
        $order->update(['status' => 'sent']);
        app(PayrollService::class)->recordForOrder($order);
        $this->dispatch('order-sent');
    }

    public function render(): View
    {
        $query = Order::with(['client:id,name', 'items:id,order_id,name_snapshot,type'])
            ->whereIn('status', ['toprint', 'tosend'])
            ->when($this->deliveryTypeFilter, fn ($q) => $q->where('delivery_type', $this->deliveryTypeFilter))
            ->when($this->deadlineTo, fn ($q) => $q->whereDate('deadline', '<=', $this->deadlineTo))
            ->orderBy('deadline')
            ->get();

        /** @var Collection<int, Order> $byStatus */
        $byStatus = $query->groupBy('status');

        return view('livewire.send-preparation.list', [
            'toprint' => $byStatus->get('toprint', collect()),
            'tosend'  => $byStatus->get('tosend', collect()),
        ]);
    }
}
