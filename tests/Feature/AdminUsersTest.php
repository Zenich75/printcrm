<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->admin = User::factory()->create(['role' => 'admin', 'must_change_password' => false]);
    $this->manager = User::factory()->create(['role' => 'manager', 'must_change_password' => false]);
});

test('admin can view users index', function (): void {
    $this->actingAs($this->admin)
        ->get(route('admin.users.index'))
        ->assertOk();
});

test('non-admin cannot view users index', function (): void {
    $this->actingAs($this->manager)
        ->get(route('admin.users.index'))
        ->assertForbidden();
});

test('admin can create a user with generated password', function (): void {
    $this->actingAs($this->admin)
        ->post(route('admin.users.store'), [
            'name' => 'Jane Designer',
            'email' => 'jane@example.com',
            'role' => 'designer',
        ])
        ->assertRedirect();

    $user = User::where('email', 'jane@example.com')->firstOrFail();
    expect($user->name)->toBe('Jane Designer');
    expect($user->role)->toBe('designer');
    expect($user->must_change_password)->toBeTrue();
});

test('admin can create a user with phone number', function (): void {
    $this->actingAs($this->admin)
        ->post(route('admin.users.store'), [
            'name' => 'Jane Designer',
            'email' => 'jane@example.com',
            'phone' => '+380501234567',
            'role' => 'designer',
        ])
        ->assertRedirect();

    $user = User::where('email', 'jane@example.com')->firstOrFail();
    expect($user->phone)->toBe('+380501234567');
});

test('admin can update a user', function (): void {
    $user = User::factory()->create(['role' => 'designer', 'must_change_password' => false]);

    $this->actingAs($this->admin)
        ->put(route('admin.users.update', $user), [
            'name' => 'Updated Name',
            'email' => $user->email,
            'role' => 'manager',
        ])
        ->assertRedirect();

    expect($user->refresh()->name)->toBe('Updated Name');
    expect($user->role)->toBe('manager');
});

test('admin can update a user phone number', function (): void {
    $user = User::factory()->create(['role' => 'designer', 'must_change_password' => false]);

    $this->actingAs($this->admin)
        ->put(route('admin.users.update', $user), [
            'name' => $user->name,
            'email' => $user->email,
            'phone' => '+380671234567',
            'role' => $user->role,
        ])
        ->assertRedirect();

    expect($user->refresh()->phone)->toBe('+380671234567');
});

test('admin can soft-delete a user', function (): void {
    $user = User::factory()->create(['role' => 'designer', 'must_change_password' => false]);

    $this->actingAs($this->admin)
        ->delete(route('admin.users.destroy', $user))
        ->assertRedirect();

    $this->assertSoftDeleted('users', ['id' => $user->id]);
});

test('store requires unique email', function (): void {
    User::factory()->create(['email' => 'taken@example.com']);

    $this->actingAs($this->admin)
        ->post(route('admin.users.store'), [
            'name' => 'Another',
            'email' => 'taken@example.com',
            'role' => 'designer',
        ])
        ->assertSessionHasErrors('email');
});

test('update allows keeping same email', function (): void {
    $user = User::factory()->create(['email' => 'same@example.com', 'role' => 'designer', 'must_change_password' => false]);

    $this->actingAs($this->admin)
        ->put(route('admin.users.update', $user), [
            'name' => 'New Name',
            'email' => 'same@example.com',
            'role' => 'designer',
        ])
        ->assertRedirect();

    expect($user->refresh()->name)->toBe('New Name');
});
