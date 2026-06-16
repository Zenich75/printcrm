<?php

declare(strict_types=1);

namespace App\Livewire\Orders;

use App\Models\Client;
use Illuminate\View\View;
use Livewire\Component;

class ClientSelect extends Component
{
    public ?int $selectedClientId = null;

    public string $search = '';

    public bool $showCreate = false;

    public string $newName = '';

    public string $newPhone = '';

    /** @var array<int, array<string, mixed>> */
    public array $clients = [];

    public function mount(): void
    {
        $this->loadClients();
    }

    public function updatedSearch(): void
    {
        $this->loadClients();
    }

    public function createClient(): void
    {
        $this->authorize('create', \App\Models\Order::class);

        $this->validate([
            'newName'  => ['required', 'string', 'max:255'],
            'newPhone' => ['nullable', 'string', 'max:50'],
        ]);

        $client = Client::create([
            'name'  => $this->newName,
            'phone' => $this->newPhone ?: null,
        ]);

        $this->clients[] = $client->only('id', 'name', 'phone');
        $this->selectedClientId = $client->id;
        $this->showCreate = false;
        $this->reset(['newName', 'newPhone']);
        $this->dispatch('client-selected', id: $client->id);
    }

    public function selectClient(int $id): void
    {
        $this->selectedClientId = $id;
        $this->dispatch('client-selected', id: $id);
    }

    private function loadClients(): void
    {
        $this->clients = Client::when(
            $this->search,
            fn ($q) => $q->where('name', 'like', "%{$this->search}%")
                ->orWhere('phone', 'like', "%{$this->search}%")
                ->orWhere('company', 'like', "%{$this->search}%")
        )
            ->orderBy('name')
            ->limit(50)
            ->get(['id', 'name', 'phone', 'company'])
            ->toArray();
    }

    public function render(): View
    {
        return view('livewire.orders.client-select');
    }
}
