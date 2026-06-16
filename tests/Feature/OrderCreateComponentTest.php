<?php

declare(strict_types=1);

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('admin can access order create page', function () {
    $admin = User::factory()->create(['role' => 'admin', 'must_change_password' => false]);

    $this->actingAs($admin)
        ->get(route('orders.create'))
        ->assertOk();
});

test('designer cannot access order create page', function () {
    $designer = User::factory()->create(['role' => 'designer', 'must_change_password' => false]);

    $this->actingAs($designer)
        ->get(route('orders.create'))
        ->assertForbidden();
});

test('manager can create a new order', function () {
    $manager = User::factory()->create(['role' => 'manager', 'must_change_password' => false]);

    Livewire::actingAs($manager)
        ->test('orders.order-create')
        ->set('deadline', '2026-12-31')
        ->set('deliveryType', 'pickup')
        ->call('save');

    expect(Order::where('manager_id', $manager->id)->exists())->toBeTrue();
});

test('order create sets client_id from client-selected event', function () {
    $manager = User::factory()->create(['role' => 'manager', 'must_change_password' => false]);

    Livewire::actingAs($manager)
        ->test('orders.order-create')
        ->dispatch('client-selected', id: 99)
        ->assertSet('clientId', 99);
});

test('order create validates managerId is required', function () {
    $admin = User::factory()->create(['role' => 'admin', 'must_change_password' => false]);

    Livewire::actingAs($admin)
        ->test('orders.order-create')
        ->set('managerId', null)
        ->call('save')
        ->assertHasErrors(['managerId']);
});
