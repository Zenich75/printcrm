<?php

declare(strict_types=1);

namespace App\Livewire\Orders\Items;

use App\Models\Order;
use App\Models\OrderItem;
use App\Services\OrderTotalService;
use Illuminate\View\View;
use Livewire\Component;

class OrderItemRow extends Component
{
    public OrderItem $item;

    public bool $editing = false;

    public function toggleEdit(): void
    {
        $this->editing = ! $this->editing;
    }

    public function updateQuantity(int $qty): void
    {
        $this->authorize('update', $this->item);

        $oldQty    = $this->item->quantity;
        $unitPrice = $oldQty > 0
            ? (int) round($this->item->getRawOriginal('price_calculated') / $oldQty)
            : 0;

        $this->item->update([
            'quantity'         => $qty,
            'price_calculated' => $unitPrice * $qty,
        ]);

        $order = Order::find($this->item->order_id);
        app(OrderTotalService::class)->recalculate($order);

        $this->editing = false;
        $this->dispatch('item-updated');
    }

    public function delete(): void
    {
        $this->authorize('delete', $this->item);

        $order = Order::find($this->item->order_id);
        $this->item->delete();

        app(OrderTotalService::class)->recalculate($order);

        $this->dispatch('item-deleted');
    }

    public function render(): View
    {
        return view('livewire.orders.items.order-item-row');
    }
}
