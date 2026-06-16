<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Users;

use App\Models\User;
use Illuminate\View\View;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;

class UserList extends Component
{
    use WithPagination;

    public string $search = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function openForm(?int $id = null): void
    {
        $this->dispatch('open-user-form', id: $id);
    }

    public function deleteUser(int $id): void
    {
        User::findOrFail($id)->delete();
    }

    public function restoreUser(int $id): void
    {
        User::withTrashed()->findOrFail($id)->restore();
    }

    #[On('user-saved')]
    public function handleSaved(): void
    {
        //
    }

    public function render(): View
    {
        $users = User::withTrashed()
            ->when($this->search, fn ($q) => $q->where('name', 'like', "%{$this->search}%")
                ->orWhere('email', 'like', "%{$this->search}%"))
            ->orderByRaw('deleted_at IS NOT NULL')
            ->orderBy('name')
            ->paginate(20);

        return view('livewire.admin.users.user-list', compact('users'));
    }
}
