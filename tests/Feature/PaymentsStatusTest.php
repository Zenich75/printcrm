<?php

declare(strict_types=1);

use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Services\OrderTotalService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->admin = User::factory()->create(['role' => 'admin', 'must_change_password' => false]);

    $this->order = Order::create([
        'number'           => 'ORD-2026-0001',
        'manager_id'       => $this->admin->id,
        'status'           => 'draft',
        'payment_status'   => 'unpaid',
        'total_calculated' => 10000,
    ]);
});

test('new order has unpaid status', function (): void {
    expect($this->order->payment_status)->toBe('unpaid');
});

test('partial payment sets partial status', function (): void {
    Payment::factory()->create(['order_id' => $this->order->id, 'amount' => 5000]);

    app(OrderTotalService::class)->updatePaymentStatus($this->order);

    expect($this->order->fresh()->payment_status)->toBe('partial');
});

test('exact payment sets paid status', function (): void {
    Payment::factory()->create(['order_id' => $this->order->id, 'amount' => 10000]);

    app(OrderTotalService::class)->updatePaymentStatus($this->order);

    expect($this->order->fresh()->payment_status)->toBe('paid');
});

test('excess payment sets overpaid status', function (): void {
    Payment::factory()->create(['order_id' => $this->order->id, 'amount' => 15000]);

    app(OrderTotalService::class)->updatePaymentStatus($this->order);

    expect($this->order->fresh()->payment_status)->toBe('overpaid');
});

test('uses total_override for payment status comparison', function (): void {
    $this->order->update(['total_override' => 8000]);
    Payment::factory()->create(['order_id' => $this->order->id, 'amount' => 8000]);

    app(OrderTotalService::class)->updatePaymentStatus($this->order);

    expect($this->order->fresh()->payment_status)->toBe('paid');
});

test('payment status recalculates to unpaid after deleting payment', function (): void {
    $payment = Payment::factory()->create(['order_id' => $this->order->id, 'amount' => 10000]);

    app(OrderTotalService::class)->updatePaymentStatus($this->order);
    expect($this->order->fresh()->payment_status)->toBe('paid');

    $payment->delete();
    app(OrderTotalService::class)->updatePaymentStatus($this->order);

    expect($this->order->fresh()->payment_status)->toBe('unpaid');
});
