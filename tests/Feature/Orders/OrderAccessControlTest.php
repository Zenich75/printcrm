<?php

declare(strict_types=1);

use App\Models\CustomItemDetail;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;

it('forbids designer from viewing unassigned order', function () {
    $designer = User::factory()->designer()->create();
    $order    = Order::factory()->create(['number' => 'ORD-2026-0001']);

    $this->actingAs($designer)
        ->get(route('orders.show', $order))
        ->assertForbidden();
});

it('allows designer to view order they are assigned to', function () {
    $designer = User::factory()->designer()->create();
    $order    = Order::factory()->inwork()->create(['number' => 'ORD-2026-0001']);
    $item     = OrderItem::factory()->custom()->create(['order_id' => $order->id]);
    CustomItemDetail::factory()->create(['order_item_id' => $item->id, 'designer_id' => $designer->id]);

    $this->actingAs($designer)
        ->get(route('orders.show', $order))
        ->assertOk();
});

it('allows manager to create and view orders', function () {
    $manager = User::factory()->manager()->create();
    $order   = Order::factory()->draft()->create(['manager_id' => $manager->id, 'number' => 'ORD-2026-0001']);

    $this->actingAs($manager)
        ->get(route('orders.edit', $order))
        ->assertOk();
});

it('allows admin to rollback order to draft', function () {
    $admin = User::factory()->admin()->create();
    $order = Order::factory()->inwork()->create(['number' => 'ORD-2026-0001']);

    $this->actingAs($admin)
        ->patch(route('orders.status.update', $order), ['status' => 'draft'])
        ->assertRedirect();

    expect($order->fresh()->status)->toBe('draft');
});

it('forbids manager from rolling back to draft', function () {
    $manager = User::factory()->manager()->create();
    $order   = Order::factory()->inwork()->create(['number' => 'ORD-2026-0001']);

    $this->actingAs($manager)
        ->patch(route('orders.status.update', $order), ['status' => 'draft'])
        ->assertForbidden();
});
