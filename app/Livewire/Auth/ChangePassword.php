<?php

declare(strict_types=1);

namespace App\Livewire\Auth;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.auth')]
#[Title('Set New Password')]

class ChangePassword extends Component
{
    public string $newPassword = '';

    public string $newPasswordConfirmation = '';

    public function save(): void
    {
        $this->validate([
            'newPassword'             => 'required|min:8|same:newPasswordConfirmation',
            'newPasswordConfirmation' => 'required',
        ]);

        Auth::user()->update([
            'password'             => Hash::make($this->newPassword),
            'must_change_password' => false,
        ]);

        session()->regenerate();

        $this->redirect('/orders', navigate: true);
    }

    public function render(): \Illuminate\View\View
    {
        return view('livewire.auth.change-password');
    }
}
