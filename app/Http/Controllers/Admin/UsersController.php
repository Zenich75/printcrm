<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class UsersController extends Controller
{
    public function index(): View
    {
        return view('admin.users.index');
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $password = Str::password(12);

        User::create([
            'name'                 => $request->name,
            'email'                => $request->email,
            'phone'                => $request->phone,
            'role'                 => $request->role,
            'password'             => Hash::make($password),
            'must_change_password' => true,
        ]);

        return back()->with('success', "User created. Temporary password: {$password}");
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $user->update($request->only('name', 'email', 'phone', 'role'));

        return back()->with('success', "{$user->name} updated.");
    }

    public function destroy(User $user): RedirectResponse
    {
        $user->delete();

        return back()->with('success', "{$user->name} deleted.");
    }
}
