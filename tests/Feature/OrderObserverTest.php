<?php

declare(strict_types=1);

use App\Models\Order;
use App\Models\OrderLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->manager = User::factory()->manager()->create();
});

test('status change is logged in order_logs', function (): void {
    $order = Order::factory()->hasItems(1)->draft()->create();

    $this->actingAs($this->manager)
        ->patch(route('orders.status.update', $order), ['status' => 'new'])
        ->assertRedirect();

    expect(
        OrderLog::where('order_id', $order->id)
            ->where('field_changed', 'status')
            ->exists()
    )->toBeTrue();
});

test('old and new status values are recorded correctly', function (): void {
    $order = Order::factory()->hasItems(1)->draft()->create();

    $this->actingAs($this->manager)
        ->patch(route('orders.status.update', $order), ['status' => 'new'])
        ->assertRedirect();

    $log = OrderLog::where('order_id', $order->id)
        ->where('field_changed', 'status')
        ->first();

    expect($log->old_value)->toBe('draft')
        ->and($log->new_value)->toBe('new');
});

test('user_id is captured when authenticated user changes status', function (): void {
    $order = Order::factory()->hasItems(1)->draft()->create();

    $this->actingAs($this->manager)
        ->patch(route('orders.status.update', $order), ['status' => 'new'])
        ->assertRedirect();

    $log = OrderLog::where('order_id', $order->id)
        ->where('field_changed', 'status')
        ->first();

    expect($log->user_id)->toBe($this->manager->id);
});

test('saveQuietly does not create an order log entry', function (): void {
    $order = Order::factory()->draft()->create();

    $order->status = 'new';
    $order->saveQuietly();

    expect(OrderLog::where('order_id', $order->id)->exists())->toBeFalse();
});

test('payment_status change is logged', function (): void {
    $order = Order::factory()->create(['payment_status' => 'unpaid']);

    $order->update(['payment_status' => 'paid']);

    expect(
        OrderLog::where('order_id', $order->id)
            ->where('field_changed', 'payment_status')
            ->exists()
    )->toBeTrue();
});

test('updated_at changes are not logged', function (): void {
    $order = Order::factory()->draft()->create();

    $order->update(['notes' => 'Test note']);

    expect(
        OrderLog::where('order_id', $order->id)
            ->where('field_changed', 'updated_at')
            ->exists()
    )->toBeFalse();
});
