<?php

declare(strict_types=1);

namespace App\Livewire\Orders;

use App\Models\Order;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Component;

class OrderShow extends Component
{
    public Order $order;

    public function mount(Order $order): void
    {
        $this->authorize('view', $order);
        $order->load(['items.customItemDetail.designer', 'items.designFiles']);
    }

    public function advanceToprint(): void
    {
        $this->authorize('advanceStatus', [$this->order, 'toprint']);
        $this->order->update(['status' => 'toprint']);
        $this->dispatch('status-updated');
        session()->flash('success', __('Order marked ready for print.'));
    }

    public function render(): View
    {
        $userId = Auth::id();

        $assignedItems = $this->order->items->filter(
            fn ($item) => $item->customItemDetail?->designer_id === $userId
        );

        return view('livewire.orders.order-show-content', [
            'order'         => $this->order,
            'assignedItems' => $assignedItems,
        ]);
    }
}
