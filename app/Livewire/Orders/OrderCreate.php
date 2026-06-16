<?php

declare(strict_types=1);

namespace App\Livewire\Orders;

use App\Models\Order;
use App\Models\User;
use App\Services\OrderNumberService;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\On;
use Livewire\Component;

class OrderCreate extends Component
{
    public ?int $clientId = null;

    public ?int $managerId = null;

    public string $deadline = '';

    public string $deliveryType = '';

    public string $internalNotes = '';

    public function mount(): void
    {
        $this->managerId = Auth::id();
    }

    #[On('client-selected')]
    public function setClient(int $id): void
    {
        $this->clientId = $id;
    }

    public function save(): void
    {
        $this->authorize('create', Order::class);

        $this->validate([
            'clientId'      => ['nullable', 'exists:clients,id'],
            'managerId'     => ['required', 'exists:users,id'],
            'deadline'      => ['nullable', 'date'],
            'deliveryType'  => ['nullable', 'in:pickup,nova_poshta,courier'],
            'internalNotes' => ['nullable', 'string', 'max:2000'],
        ]);

        $order = Order::create([
            'number'         => app(OrderNumberService::class)->generate(),
            'manager_id'     => $this->managerId ?? Auth::id(),
            'client_id'      => $this->clientId,
            'status'         => 'draft',
            'payment_status' => 'unpaid',
            'deadline'       => $this->deadline ?: null,
            'delivery_type'  => $this->deliveryType ?: null,
            'internal_notes' => $this->internalNotes,
        ]);

        $this->redirect(route('orders.edit', $order), navigate: true);
    }

    public function render(): View
    {
        $managers = Auth::user()->role === 'admin'
            ? User::managers()->orderBy('name')->get()
            : collect([Auth::user()]);

        return view('livewire.orders.order-create-form', compact('managers'));
    }
}
