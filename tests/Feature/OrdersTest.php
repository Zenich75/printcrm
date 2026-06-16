<?php

declare(strict_types=1);

use App\Models\Order;
use App\Models\User;
use App\Services\OrderNumberService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->admin = User::factory()->create(['role' => 'admin', 'must_change_password' => false]);
    $this->manager = User::factory()->create(['role' => 'manager', 'must_change_password' => false]);
    $this->designer = User::factory()->create(['role' => 'designer', 'must_change_password' => false]);
});

// ─── OrderNumberService ───────────────────────────────────────────────────────

test('order number service generates sequential numbers', function (): void {
    $service = app(OrderNumberService::class);

    $first = $service->generate();
    Order::create(['number' => $first, 'manager_id' => $this->admin->id, 'status' => 'draft', 'payment_status' => 'unpaid']);

    $second = $service->generate();
    expect($second)->not->toBe($first);
    expect($second)->toMatch('/^ORD-\d{4}-\d{4}$/');
});

test('order number service uses current year', function (): void {
    $service = app(OrderNumberService::class);
    $number = $service->generate();
    expect($number)->toStartWith('ORD-' . now()->year . '-');
});

// ─── Orders CRUD ─────────────────────────────────────────────────────────────

test('unauthenticated user cannot access orders', function (): void {
    $this->get(route('orders.index'))->assertRedirect(route('login'));
});

test('admin can view orders index', function (): void {
    $this->actingAs($this->admin)
        ->get(route('orders.index'))
        ->assertOk();
});

test('manager can view orders index', function (): void {
    $this->actingAs($this->manager)
        ->get(route('orders.index'))
        ->assertOk();
});

test('designer can view orders index', function (): void {
    $this->actingAs($this->designer)
        ->get(route('orders.index'))
        ->assertOk();
});

test('admin can create an order', function (): void {
    $this->actingAs($this->admin)
        ->post(route('orders.store'), [
            'delivery_type' => 'pickup',
        ])
        ->assertRedirect();

    $order = Order::first();
    expect($order)->not->toBeNull();
    expect($order->number)->toMatch('/^ORD-\d{4}-\d{4}$/');
    expect($order->status)->toBe('draft');
    expect($order->manager_id)->toBe($this->admin->id);
});

test('store assigns manager_id from authenticated user when not specified', function (): void {
    $this->actingAs($this->manager)
        ->post(route('orders.store'), [])
        ->assertRedirect();

    expect(Order::first()->manager_id)->toBe($this->manager->id);
});

test('designer cannot create an order', function (): void {
    $this->actingAs($this->designer)
        ->post(route('orders.store'), [])
        ->assertForbidden();
});

test('admin can update an order', function (): void {
    $order = Order::create(['number' => 'ORD-2026-0001', 'manager_id' => $this->admin->id, 'status' => 'draft', 'payment_status' => 'unpaid']);

    $this->actingAs($this->admin)
        ->put(route('orders.update', $order), [
            'delivery_type' => 'nova_poshta',
            'ttn' => '20451234567890',
        ])
        ->assertRedirect();

    expect($order->refresh()->delivery_type)->toBe('nova_poshta');
    expect($order->ttn)->toBe('20451234567890');
});

test('admin can delete a draft order', function (): void {
    $order = Order::create(['number' => 'ORD-2026-0001', 'manager_id' => $this->admin->id, 'status' => 'draft', 'payment_status' => 'unpaid']);

    $this->actingAs($this->admin)
        ->delete(route('orders.destroy', $order))
        ->assertRedirect(route('orders.index'));

    $this->assertSoftDeleted('orders', ['id' => $order->id]);
});

test('manager cannot delete a non-draft order', function (): void {
    $order = Order::create(['number' => 'ORD-2026-0001', 'manager_id' => $this->manager->id, 'status' => 'new', 'payment_status' => 'unpaid']);

    $this->actingAs($this->manager)
        ->delete(route('orders.destroy', $order))
        ->assertForbidden();
});

// ─── Order Status Transitions ─────────────────────────────────────────────────

test('admin can advance order from draft to new', function (): void {
    $order = Order::create(['number' => 'ORD-2026-0001', 'manager_id' => $this->admin->id, 'status' => 'draft', 'payment_status' => 'unpaid']);
    $order->items()->create(['type' => 'product', 'name_snapshot' => 'Test', 'quantity' => 1, 'price_calculated' => 0]);

    $this->actingAs($this->admin)
        ->patch(route('orders.status.update', $order), ['status' => 'new'])
        ->assertRedirect();

    expect($order->refresh()->status)->toBe('new');
});

test('cannot advance to new without items', function (): void {
    $order = Order::create(['number' => 'ORD-2026-0001', 'manager_id' => $this->admin->id, 'status' => 'draft', 'payment_status' => 'unpaid']);

    $this->actingAs($this->admin)
        ->patch(route('orders.status.update', $order), ['status' => 'new'])
        ->assertSessionHasErrors('status');
});

test('cannot skip status steps', function (): void {
    $order = Order::create(['number' => 'ORD-2026-0001', 'manager_id' => $this->admin->id, 'status' => 'draft', 'payment_status' => 'unpaid']);

    $this->actingAs($this->admin)
        ->patch(route('orders.status.update', $order), ['status' => 'inwork'])
        ->assertSessionHasErrors('status');
});

test('admin can roll back any order to draft', function (): void {
    $order = Order::create(['number' => 'ORD-2026-0001', 'manager_id' => $this->admin->id, 'status' => 'inwork', 'payment_status' => 'unpaid']);

    $this->actingAs($this->admin)
        ->patch(route('orders.status.update', $order), ['status' => 'draft'])
        ->assertRedirect();

    expect($order->refresh()->status)->toBe('draft');
});

test('designer cannot advance order', function (): void {
    $order = Order::create(['number' => 'ORD-2026-0001', 'manager_id' => $this->admin->id, 'status' => 'draft', 'payment_status' => 'unpaid']);

    $this->actingAs($this->designer)
        ->patch(route('orders.status.update', $order), ['status' => 'new'])
        ->assertForbidden();
});

// ─── OrderTotalService ────────────────────────────────────────────────────────

test('order total service recalculates total from items', function (): void {
    $order = Order::create(['number' => 'ORD-2026-0001', 'manager_id' => $this->admin->id, 'status' => 'draft', 'payment_status' => 'unpaid']);
    $order->items()->create(['type' => 'product', 'name_snapshot' => 'Cards', 'quantity' => 1, 'price_calculated' => 5000]);
    $order->items()->create(['type' => 'product', 'name_snapshot' => 'Flyer', 'quantity' => 1, 'price_calculated' => 3000]);

    app(\App\Services\OrderTotalService::class)->recalculate($order);

    expect($order->refresh()->getRawOriginal('total_calculated'))->toBe(8000);
});

test('order total service updates payment status to unpaid when no payments', function (): void {
    $order = Order::create(['number' => 'ORD-2026-0001', 'manager_id' => $this->admin->id, 'status' => 'draft', 'payment_status' => 'paid']);
    $order->items()->create(['type' => 'product', 'name_snapshot' => 'Cards', 'quantity' => 1, 'price_calculated' => 5000]);

    app(\App\Services\OrderTotalService::class)->recalculate($order);

    expect($order->refresh()->payment_status)->toBe('unpaid');
});
