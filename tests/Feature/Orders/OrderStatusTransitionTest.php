<?php

declare(strict_types=1);

use App\Models\CustomItemDetail;
use App\Models\DesignerPayroll;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderLog;
use App\Models\User;

it('rejects advancing draft without items', function () {
    $manager = User::factory()->manager()->create();
    $order   = Order::factory()->draft()->create(['number' => 'ORD-2026-0001']);

    $this->actingAs($manager)
        ->patch(route('orders.status.update', $order), ['status' => 'new'])
        ->assertRedirect();

    expect($order->fresh()->status)->toBe('draft');
});

it('advances draft to new when items exist', function () {
    $manager = User::factory()->manager()->create();
    $order   = Order::factory()->draft()->create(['number' => 'ORD-2026-0001']);
    $order->items()->create(['type' => 'product', 'name_snapshot' => 'Test', 'quantity' => 1, 'price_calculated' => 0, 'sort_order' => 0]);

    $this->actingAs($manager)
        ->patch(route('orders.status.update', $order), ['status' => 'new'])
        ->assertRedirect();

    expect($order->fresh()->status)->toBe('new');
});

it('allows full lifecycle as manager', function () {
    $manager = User::factory()->manager()->create();
    $order   = Order::factory()->draft()->create(['number' => 'ORD-2026-0001']);
    $order->items()->create(['type' => 'product', 'name_snapshot' => 'Test', 'quantity' => 1, 'price_calculated' => 0, 'sort_order' => 0]);

    foreach (['new', 'inwork', 'toprint', 'tosend', 'sent'] as $status) {
        $this->actingAs($manager)
            ->patch(route('orders.status.update', $order), ['status' => $status]);
        expect($order->fresh()->status)->toBe($status);
    }
});

it('logs status change in order_logs', function () {
    $manager = User::factory()->manager()->create();
    $order   = Order::factory()->draft()->create(['number' => 'ORD-2026-0001']);
    $order->items()->create(['type' => 'product', 'name_snapshot' => 'Test', 'quantity' => 1, 'price_calculated' => 0, 'sort_order' => 0]);

    $this->actingAs($manager)
        ->patch(route('orders.status.update', $order), ['status' => 'new']);

    expect(
        OrderLog::where('order_id', $order->id)->where('field_changed', 'status')->exists()
    )->toBeTrue();
});

it('records payroll when order is marked sent', function () {
    $designer = User::factory()->designer()->create();
    $order    = Order::factory()->tosend()->create(['number' => 'ORD-2026-0001']);
    $item     = OrderItem::factory()->custom()->create(['order_id' => $order->id]);
    CustomItemDetail::factory()->create(['order_item_id' => $item->id, 'designer_id' => $designer->id]);

    $manager = User::factory()->manager()->create();
    $this->actingAs($manager)
        ->patch(route('orders.status.update', $order), ['status' => 'sent']);

    expect(DesignerPayroll::where('designer_id', $designer->id)->exists())->toBeTrue();
});
