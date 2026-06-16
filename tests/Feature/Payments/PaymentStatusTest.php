<?php

declare(strict_types=1);

use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Services\OrderTotalService;

it('sets unpaid on new order', function () {
    $order = Order::factory()->create(['number' => 'ORD-2026-0001', 'total_calculated' => 10000]);
    expect($order->payment_status)->toBe('unpaid');
});

it('sets partial on partial payment', function () {
    $order = Order::factory()->create(['number' => 'ORD-2026-0001', 'total_calculated' => 10000]);
    Payment::factory()->create(['order_id' => $order->id, 'amount' => 5000]);

    app(OrderTotalService::class)->updatePaymentStatus($order->fresh());

    expect($order->fresh()->payment_status)->toBe('partial');
});

it('sets paid on exact payment', function () {
    $order = Order::factory()->create(['number' => 'ORD-2026-0001', 'total_calculated' => 10000]);
    Payment::factory()->create(['order_id' => $order->id, 'amount' => 10000]);

    app(OrderTotalService::class)->updatePaymentStatus($order->fresh());

    expect($order->fresh()->payment_status)->toBe('paid');
});

it('sets overpaid on excess payment', function () {
    $order = Order::factory()->create(['number' => 'ORD-2026-0001', 'total_calculated' => 10000]);
    Payment::factory()->create(['order_id' => $order->id, 'amount' => 12000]);

    app(OrderTotalService::class)->updatePaymentStatus($order->fresh());

    expect($order->fresh()->payment_status)->toBe('overpaid');
});

it('uses total_override for payment status comparison', function () {
    $order = Order::factory()->create(['number' => 'ORD-2026-0001', 'total_calculated' => 10000, 'total_override' => 8000]);
    Payment::factory()->create(['order_id' => $order->id, 'amount' => 8000]);

    app(OrderTotalService::class)->updatePaymentStatus($order->fresh());

    expect($order->fresh()->payment_status)->toBe('paid');
});

it('recalculates status on payment deletion', function () {
    $order   = Order::factory()->create(['number' => 'ORD-2026-0001', 'total_calculated' => 10000]);
    $payment = Payment::factory()->create(['order_id' => $order->id, 'amount' => 10000]);

    app(OrderTotalService::class)->updatePaymentStatus($order->fresh());
    expect($order->fresh()->payment_status)->toBe('paid');

    $payment->delete();
    app(OrderTotalService::class)->updatePaymentStatus($order->fresh());
    expect($order->fresh()->payment_status)->toBe('unpaid');
});
