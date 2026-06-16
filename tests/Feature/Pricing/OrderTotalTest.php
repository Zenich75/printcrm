<?php

declare(strict_types=1);

use App\Models\CustomItemDetail;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Paper;
use App\Models\Payment;
use App\Models\User;
use App\Services\OrderTotalService;

it('sums item prices for total', function () {
    $manager = User::factory()->manager()->create();
    $order   = Order::factory()->create(['manager_id' => $manager->id, 'number' => 'ORD-2026-0001']);

    $order->items()->create(['type' => 'product', 'name_snapshot' => 'A', 'quantity' => 1, 'price_calculated' => 3000, 'sort_order' => 0]);
    $order->items()->create(['type' => 'product', 'name_snapshot' => 'B', 'quantity' => 1, 'price_calculated' => 7000, 'sort_order' => 1]);

    app(OrderTotalService::class)->recalculate($order->fresh());

    expect($order->fresh()->getRawOriginal('total_calculated'))->toBe(10000);
});

it('uses price_override instead of price_calculated', function () {
    $manager = User::factory()->manager()->create();
    $order   = Order::factory()->create(['manager_id' => $manager->id, 'number' => 'ORD-2026-0001']);

    $order->items()->create(['type' => 'product', 'name_snapshot' => 'A', 'quantity' => 1, 'price_calculated' => 5000, 'price_override' => 3000, 'sort_order' => 0]);

    app(OrderTotalService::class)->recalculate($order->fresh());

    expect($order->fresh()->getRawOriginal('total_calculated'))->toBe(3000);
});

it('uses total_override for payment status comparison', function () {
    $manager = User::factory()->manager()->create();
    $order   = Order::factory()->create(['manager_id' => $manager->id, 'number' => 'ORD-2026-0001', 'total_calculated' => 10000, 'total_override' => 8000]);
    Payment::factory()->create(['order_id' => $order->id, 'amount' => 8000]);

    app(OrderTotalService::class)->updatePaymentStatus($order->fresh());

    expect($order->fresh()->payment_status)->toBe('paid');
});

it('adds paper delivery cost once per unique paper', function () {
    $manager = User::factory()->manager()->create();
    $paper   = Paper::factory()->create(['delivery_cost' => 500, 'price_per_sheet' => 30]);
    $order   = Order::factory()->create(['manager_id' => $manager->id, 'number' => 'ORD-2026-0001']);

    $item1 = $order->items()->create(['type' => 'custom', 'name_snapshot' => 'Item 1', 'quantity' => 1, 'price_calculated' => 0, 'sort_order' => 0]);
    CustomItemDetail::factory()->create(['order_item_id' => $item1->id, 'paper_id' => $paper->id]);
    $item2 = $order->items()->create(['type' => 'custom', 'name_snapshot' => 'Item 2', 'quantity' => 1, 'price_calculated' => 0, 'sort_order' => 1]);
    CustomItemDetail::factory()->create(['order_item_id' => $item2->id, 'paper_id' => $paper->id]);

    app(OrderTotalService::class)->recalculate($order->fresh());

    // Same paper → delivery cost charged once only = 500
    expect($order->fresh()->getRawOriginal('total_calculated'))->toBe(500);
});

it('adds delivery cost separately for different papers', function () {
    $manager = User::factory()->manager()->create();
    $paper1  = Paper::factory()->create(['delivery_cost' => 500, 'price_per_sheet' => 30]);
    $paper2  = Paper::factory()->create(['delivery_cost' => 300, 'price_per_sheet' => 45]);
    $order   = Order::factory()->create(['manager_id' => $manager->id, 'number' => 'ORD-2026-0001']);

    $item1 = $order->items()->create(['type' => 'custom', 'name_snapshot' => 'Item 1', 'quantity' => 1, 'price_calculated' => 0, 'sort_order' => 0]);
    CustomItemDetail::factory()->create(['order_item_id' => $item1->id, 'paper_id' => $paper1->id]);
    $item2 = $order->items()->create(['type' => 'custom', 'name_snapshot' => 'Item 2', 'quantity' => 1, 'price_calculated' => 0, 'sort_order' => 1]);
    CustomItemDetail::factory()->create(['order_item_id' => $item2->id, 'paper_id' => $paper2->id]);

    app(OrderTotalService::class)->recalculate($order->fresh());

    // Different papers → both delivery costs = 800
    expect($order->fresh()->getRawOriginal('total_calculated'))->toBe(800);
});
