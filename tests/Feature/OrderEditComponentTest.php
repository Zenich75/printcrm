<?php

declare(strict_types=1);

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('admin can view order edit page', function () {
    $admin = User::factory()->create(['role' => 'admin', 'must_change_password' => false]);
    $order = Order::factory()->create(['manager_id' => $admin->id, 'number' => 'ORD-2026-0001']);

    $this->actingAs($admin)
        ->get(route('orders.edit', $order))
        ->assertOk()
        ->assertSee($order->number);
});

test('designer cannot access order edit page', function () {
    $designer = User::factory()->create(['role' => 'designer', 'must_change_password' => false]);
    $admin    = User::factory()->create(['role' => 'admin', 'must_change_password' => false]);
    $order    = Order::factory()->create(['manager_id' => $admin->id, 'number' => 'ORD-2026-0001']);

    $this->actingAs($designer)
        ->get(route('orders.edit', $order))
        ->assertForbidden();
});

test('manager can advance order status from draft to new with items', function () {
    $manager = User::factory()->create(['role' => 'manager', 'must_change_password' => false]);
    $order   = Order::factory()->draft()->create(['manager_id' => $manager->id, 'number' => 'ORD-2026-0001']);
    $order->items()->create([
        'type' => 'product', 'name_snapshot' => 'Test', 'quantity' => 10,
        'price_calculated' => 1000, 'sort_order' => 0,
    ]);

    Livewire::actingAs($manager)
        ->test('orders.order-edit', ['order' => $order])
        ->call('advanceStatus', 'new')
        ->assertHasNoErrors();

    expect($order->fresh()->status)->toBe('new');
});

test('advancing to new fails without items', function () {
    $manager = User::factory()->create(['role' => 'manager', 'must_change_password' => false]);
    $order   = Order::factory()->draft()->create(['manager_id' => $manager->id, 'number' => 'ORD-2026-0001']);

    Livewire::actingAs($manager)
        ->test('orders.order-edit', ['order' => $order])
        ->call('advanceStatus', 'new');

    expect($order->fresh()->status)->toBe('draft');
});

test('admin can delete order', function () {
    $admin = User::factory()->create(['role' => 'admin', 'must_change_password' => false]);
    $order = Order::factory()->draft()->create(['manager_id' => $admin->id, 'number' => 'ORD-2026-0001']);

    Livewire::actingAs($admin)
        ->test('orders.order-edit', ['order' => $order])
        ->call('deleteOrder');

    expect(Order::find($order->id))->toBeNull();
});

test('profile edit page is accessible to authenticated users', function () {
    $admin = User::factory()->create(['role' => 'admin', 'must_change_password' => false]);

    $this->actingAs($admin)
        ->get('/profile')
        ->assertOk()
        ->assertSee(__('My Profile'));
});
