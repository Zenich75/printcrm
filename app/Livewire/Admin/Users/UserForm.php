<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Users;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Livewire\Attributes\On;
use Livewire\Component;

class UserForm extends Component
{
    public ?int $modelId = null;

    public string $name = '';

    public string $email = '';

    public string $phone = '';

    public string $role = 'manager';

    public ?string $generatedPassword = null;

    #[On('open-user-form')]
    public function openForm(?int $id = null): void
    {
        $this->reset(['name', 'email', 'phone', 'generatedPassword']);
        $this->role    = 'manager';
        $this->modelId = $id;

        if ($id) {
            $user        = User::findOrFail($id);
            $this->name  = $user->name;
            $this->email = $user->email;
            $this->phone = $user->phone ?? '';
            $this->role  = $user->role;
        }

        $this->modal('user-form')->show();
    }

    public function save(): void
    {
        $this->validate([
            'name'  => 'required|string|max:255',
            'email' => 'required|email|unique:users,email' . ($this->modelId ? ",{$this->modelId}" : ''),
            'phone' => 'nullable|string|max:30',
            'role'  => 'required|in:admin,manager,designer',
        ]);

        if ($this->modelId) {
            User::findOrFail($this->modelId)->update([
                'name'  => $this->name,
                'email' => $this->email,
                'phone' => $this->phone ?: null,
                'role'  => $this->role,
            ]);

            $this->modal('user-form')->close();
            $this->dispatch('user-saved');

            return;
        }

        $password = Str::password(12);

        User::create([
            'name'                 => $this->name,
            'email'                => $this->email,
            'phone'                => $this->phone ?: null,
            'role'                 => $this->role,
            'password'             => Hash::make($password),
            'must_change_password' => true,
        ]);

        $this->generatedPassword = $password;
        $this->reset(['name', 'email', 'phone']);
        $this->role = 'manager';
        $this->dispatch('user-saved');
    }

    public function render(): View
    {
        return view('livewire.admin.users.user-form');
    }
}
