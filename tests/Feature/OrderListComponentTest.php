<?php

declare(strict_types=1);

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('admin can view orders list component', function () {
    $admin = User::factory()->create(['role' => 'admin', 'must_change_password' => false]);
    Order::factory()->create(['manager_id' => $admin->id, 'number' => 'ORD-2026-0001']);

    Livewire::actingAs($admin)
        ->test('orders.order-list')
        ->assertViewIs('livewire.orders.order-list-table');
});

test('manager sees order list page', function () {
    $manager = User::factory()->create(['role' => 'manager', 'must_change_password' => false]);
    Order::factory()->create(['manager_id' => $manager->id, 'number' => 'ORD-2026-0001']);

    $this->actingAs($manager)
        ->get(route('orders.index'))
        ->assertOk();
});

test('designer is redirected to my-orders from home', function () {
    $designer = User::factory()->create(['role' => 'designer', 'must_change_password' => false]);

    $this->actingAs($designer)
        ->get(route('home'))
        ->assertRedirect(route('orders.my'));
});

test('non-designer is redirected to orders index from home', function () {
    $manager = User::factory()->create(['role' => 'manager', 'must_change_password' => false]);

    $this->actingAs($manager)
        ->get(route('home'))
        ->assertRedirect(route('orders.index'));
});

test('orders list filters by status', function () {
    $admin = User::factory()->create(['role' => 'admin', 'must_change_password' => false]);
    $draft = Order::factory()->draft()->create(['manager_id' => $admin->id, 'number' => 'ORD-2026-0001']);
    $new   = Order::factory()->create(['manager_id' => $admin->id, 'status' => 'new', 'number' => 'ORD-2026-0002']);

    Livewire::actingAs($admin)
        ->test('orders.order-list')
        ->set('statusFilter', 'draft')
        ->assertViewHas('orders', fn ($orders) => $orders->contains($draft) && ! $orders->contains($new));
});

test('orders list search filters by number', function () {
    $admin = User::factory()->create(['role' => 'admin', 'must_change_password' => false]);
    $order = Order::factory()->create(['manager_id' => $admin->id, 'number' => 'ORD-UNIQUE-99']);
    Order::factory()->create(['manager_id' => $admin->id, 'number' => 'ORD-OTHER-01']);

    Livewire::actingAs($admin)
        ->test('orders.order-list')
        ->set('search', 'UNIQUE-99')
        ->assertViewHas('orders', fn ($orders) => $orders->contains($order));
});

test('my-orders route is only accessible to designers', function () {
    $manager = User::factory()->create(['role' => 'manager', 'must_change_password' => false]);

    $this->actingAs($manager)
        ->get(route('orders.my'))
        ->assertForbidden();
});

test('designer can access my-orders page', function () {
    $designer = User::factory()->create(['role' => 'designer', 'must_change_password' => false]);

    $this->actingAs($designer)
        ->get(route('orders.my'))
        ->assertOk();
});
