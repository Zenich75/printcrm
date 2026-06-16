<?php

declare(strict_types=1);

namespace App\Livewire\Clients;

use App\Models\Client;
use Illuminate\View\View;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;

class ClientList extends Component
{
    use WithPagination;

    public string $search = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function openForm(?int $id = null): void
    {
        $this->dispatch('open-client-form', id: $id);
    }

    public function delete(int $id): void
    {
        $client = Client::withCount('orders')->findOrFail($id);

        if ($client->orders_count > 0) {
            return;
        }

        $client->delete();
    }

    #[On('client-saved')]
    public function handleSaved(): void
    {
        //
    }

    public function render(): View
    {
        $clients = Client::withCount('orders')
            ->when($this->search, fn ($q) => $q->where('name', 'like', "%{$this->search}%")
                ->orWhere('phone', 'like', "%{$this->search}%")
                ->orWhere('email', 'like', "%{$this->search}%")
                ->orWhere('company', 'like', "%{$this->search}%"))
            ->orderBy('name')
            ->paginate(20);

        return view('livewire.clients.client-list', compact('clients'));
    }
}
