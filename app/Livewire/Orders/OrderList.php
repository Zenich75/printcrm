<?php

declare(strict_types=1);

namespace App\Livewire\Orders;

use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Component;
use Livewire\WithPagination;

class OrderList extends Component
{
    use WithPagination;

    public string $search = '';

    public string $statusFilter = '';

    public string $paymentStatusFilter = '';

    public ?int $managerFilter = null;

    public string $deadlineFrom = '';

    public string $deadlineTo = '';

    public string $sortBy = 'created_at';

    public string $sortDir = 'desc';

    public string $scope = 'all';

    /** @var array<string, string> */
    protected $queryString = ['search', 'statusFilter', 'paymentStatusFilter', 'managerFilter'];

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'statusFilter', 'paymentStatusFilter', 'managerFilter', 'deadlineFrom', 'deadlineTo']);
        $this->resetPage();
    }

    public function render(): View
    {
        $user = Auth::user();

        $orders = Order::query()
            ->when($this->scope === 'assigned' || $user->role === 'designer', fn ($q) => $q->forUser($user))
            ->when($this->search, fn ($q) => $q->where(function ($q): void {
                $q->where('number', 'like', "%{$this->search}%")
                    ->orWhereHas('client', fn ($q) => $q->where('name', 'like', "%{$this->search}%"));
            }))
            ->when($this->statusFilter, fn ($q) => $q->where('status', $this->statusFilter))
            ->when($this->paymentStatusFilter, fn ($q) => $q->where('payment_status', $this->paymentStatusFilter))
            ->when($this->managerFilter, fn ($q) => $q->where('manager_id', $this->managerFilter))
            ->when($this->deadlineFrom, fn ($q) => $q->where('deadline', '>=', $this->deadlineFrom))
            ->when($this->deadlineTo, fn ($q) => $q->where('deadline', '<=', $this->deadlineTo))
            ->with(['manager:id,name', 'client:id,name'])
            ->withCount('items')
            ->orderBy($this->sortBy, $this->sortDir)
            ->paginate(20);

        $managers = $user->role === 'admin'
            ? User::managers()->orderBy('name')->get()
            : collect();

        $hasFilters = $this->search || $this->statusFilter || $this->paymentStatusFilter
            || $this->managerFilter || $this->deadlineFrom || $this->deadlineTo;

        return view('livewire.orders.order-list-table', compact('orders', 'managers', 'hasFilters'));
    }
}
