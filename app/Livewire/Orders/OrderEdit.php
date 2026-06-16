<?php

declare(strict_types=1);

namespace App\Livewire\Orders;

use App\Models\Order;
use App\Models\User;
use App\Services\OrderTotalService;
use App\Services\PayrollService;
use App\Support\OrderStatusHelper;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\On;
use Livewire\Component;

class OrderEdit extends Component
{
    public Order $order;

    public ?int $totalOverride = null;

    public function mount(): void
    {
        $this->totalOverride = $this->order->getRawOriginal('total_override');
    }

    public function updatedTotalOverride(): void
    {
        $this->order->saveQuietly(['total_override' => $this->totalOverride]);
        app(OrderTotalService::class)->recalculate($this->order->fresh());
        $this->order->refresh();
    }

    public function advanceStatus(string $target): void
    {
        $this->authorize('advanceStatus', [$this->order, $target]);

        if ($target === 'new' && $this->order->items()->count() === 0) {
            session()->flash('error', __('Order must have at least one item.'));
            return;
        }

        $this->order->update(['status' => $target]);

        if ($target === 'sent') {
            app(PayrollService::class)->recordForOrder($this->order);
        }

        $this->dispatch('status-updated');
        session()->flash('success', __('Status updated to :status.', ['status' => OrderStatusHelper::label($target)]));
    }

    public function deleteOrder(): void
    {
        $this->authorize('delete', $this->order);
        $this->order->delete();
        $this->redirect(route('orders.index'), navigate: true);
    }

    #[On('item-deleted')]
    #[On('item-updated')]
    public function refreshOrder(): void
    {
        $this->order->refresh();
    }

    public function render(): View
    {
        $this->order->load([
            'manager:id,name',
            'client',
            'items' => fn ($q) => $q->with([
                'product:id,name,price,archived_at',
                'templateService:id,name,price,archived_at',
                'customItemDetail.format:id,name,units_per_sra3_sheet',
                'customItemDetail.paper:id,name,price_per_sheet,delivery_cost',
                'customItemDetail.designer:id,name',
                'customItemServices.customService:id,name',
                'designFiles.uploader:id,name',
            ]),
            'payments.bankTransaction',
            'payments.createdBy:id,name',
            'logs'  => fn ($q) => $q->with('user:id,name')->latest()->limit(100),
        ]);

        $nextStatus = OrderStatusHelper::nextStatus($this->order->status);
        $isAdmin    = Auth::user()->role === 'admin';

        $managers = $isAdmin
            ? User::managers()->orderBy('name')->get()
            : collect();

        return view('livewire.orders.order-edit-form', compact('nextStatus', 'isAdmin', 'managers'));
    }
}
