<?php

declare(strict_types=1);

namespace App\Livewire\Clients;

use App\Models\Client;
use Illuminate\View\View;
use Livewire\Attributes\On;
use Livewire\Component;

class ClientForm extends Component
{
    public ?int $modelId = null;

    public string $name = '';

    public string $phone = '';

    public string $email = '';

    public string $company = '';

    #[On('open-client-form')]
    public function openForm(?int $id = null): void
    {
        $this->reset(['name', 'phone', 'email', 'company', 'modelId']);
        $this->modelId = $id;

        if ($id) {
            $client          = Client::findOrFail($id);
            $this->name      = $client->name;
            $this->phone     = $client->phone ?? '';
            $this->email     = $client->email ?? '';
            $this->company   = $client->company ?? '';
        }

        $this->modal('client-form')->show();
    }

    public function save(): void
    {
        $this->validate([
            'name'    => 'required|string|max:255',
            'phone'   => 'nullable|string|max:50',
            'email'   => 'nullable|email|max:255',
            'company' => 'nullable|string|max:255',
        ]);

        $data = [
            'name'    => $this->name,
            'phone'   => $this->phone ?: null,
            'email'   => $this->email ?: null,
            'company' => $this->company ?: null,
        ];

        if ($this->modelId) {
            Client::findOrFail($this->modelId)->update($data);
        } else {
            Client::create($data);
        }

        $this->modal('client-form')->close();
        $this->dispatch('client-saved');
    }

    public function render(): View
    {
        return view('livewire.clients.client-form');
    }
}
