<?php

declare(strict_types=1);

use App\Models\Client;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\TemplateService;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->admin = User::factory()->create(['role' => 'admin', 'must_change_password' => false]);
    $this->manager = User::factory()->create(['role' => 'manager', 'must_change_password' => false]);
    $this->designer = User::factory()->create(['role' => 'designer', 'must_change_password' => false]);

    $this->order = Order::create([
        'number' => 'ORD-2026-0001',
        'manager_id' => $this->admin->id,
        'status' => 'draft',
        'payment_status' => 'unpaid',
    ]);
});

// ─── Add product item ─────────────────────────────────────────────────────────

test('manager can add a product item to an order', function (): void {
    $product = Product::create(['name' => 'Business Cards', 'price' => 5000, 'is_active' => true]);

    $this->actingAs($this->manager)
        ->post(route('orders.items.store', $this->order), [
            'type' => 'product',
            'product_id' => $product->id,
            'quantity' => 3,
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('order_items', [
        'order_id' => $this->order->id,
        'type' => 'product',
        'product_id' => $product->id,
        'name_snapshot' => 'Business Cards',
        'quantity' => 3,
        'price_calculated' => 15000,
    ]);
});

test('adding a product item recalculates order total', function (): void {
    $product = Product::create(['name' => 'Flyer', 'price' => 2000, 'is_active' => true]);

    $this->actingAs($this->admin)
        ->post(route('orders.items.store', $this->order), [
            'type' => 'product',
            'product_id' => $product->id,
            'quantity' => 2,
        ]);

    expect($this->order->refresh()->getRawOriginal('total_calculated'))->toBe(4000);
});

test('product fixed markup is included in order item price', function (): void {
    $product = Product::create(['name' => 'Cards', 'price' => 5000, 'fixed_markup' => 1000, 'is_active' => true]);

    $this->actingAs($this->manager)
        ->post(route('orders.items.store', $this->order), [
            'type' => 'product',
            'product_id' => $product->id,
            'quantity' => 2,
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('order_items', [
        'order_id'         => $this->order->id,
        'product_id'       => $product->id,
        'quantity'         => 2,
        'price_calculated' => 12000, // (5000 + 1000) * 2
    ]);
});

test('manager can add a template service item', function (): void {
    $service = TemplateService::create(['name' => 'Logo Design', 'price' => 50000, 'is_active' => true]);

    $this->actingAs($this->manager)
        ->post(route('orders.items.store', $this->order), [
            'type' => 'template_service',
            'template_service_id' => $service->id,
            'quantity' => 1,
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('order_items', [
        'order_id' => $this->order->id,
        'type' => 'template_service',
        'name_snapshot' => 'Logo Design',
        'price_calculated' => 50000,
    ]);
});

test('designer cannot add items to an order', function (): void {
    $product = Product::create(['name' => 'Cards', 'price' => 1000, 'is_active' => true]);

    $this->actingAs($this->designer)
        ->post(route('orders.items.store', $this->order), [
            'type' => 'product',
            'product_id' => $product->id,
        ])
        ->assertForbidden();
});

test('archived product is flagged on item', function (): void {
    $product = Product::create(['name' => 'Old Product', 'price' => 1000, 'is_active' => false, 'archived_at' => now()]);

    $this->actingAs($this->admin)
        ->post(route('orders.items.store', $this->order), [
            'type' => 'product',
            'product_id' => $product->id,
        ]);

    $this->assertDatabaseHas('order_items', [
        'order_id' => $this->order->id,
        'is_archived_snapshot' => true,
    ]);
});

test('sort_order increments for each new item', function (): void {
    $p1 = Product::create(['name' => 'A', 'price' => 100, 'is_active' => true]);
    $p2 = Product::create(['name' => 'B', 'price' => 200, 'is_active' => true]);

    $this->actingAs($this->admin)->post(route('orders.items.store', $this->order), ['type' => 'product', 'product_id' => $p1->id]);
    $this->actingAs($this->admin)->post(route('orders.items.store', $this->order), ['type' => 'product', 'product_id' => $p2->id]);

    $items = $this->order->items()->orderBy('sort_order')->get();
    expect($items[0]->sort_order)->toBeLessThan($items[1]->sort_order);
});

// ─── Update item ──────────────────────────────────────────────────────────────

test('manager can update item quantity', function (): void {
    $product = Product::create(['name' => 'Cards', 'price' => 1000, 'is_active' => true]);
    $item = $this->order->items()->create([
        'type' => 'product',
        'product_id' => $product->id,
        'name_snapshot' => 'Cards',
        'quantity' => 2,
        'price_calculated' => 2000,
    ]);

    $this->actingAs($this->manager)
        ->put(route('orders.items.update', [$this->order, $item]), ['quantity' => 5])
        ->assertRedirect();

    expect($item->refresh()->quantity)->toBe(5);
    expect($item->getRawOriginal('price_calculated'))->toBe(5000);
});

test('cannot update archived item', function (): void {
    $item = $this->order->items()->create([
        'type' => 'product',
        'name_snapshot' => 'Old',
        'quantity' => 1,
        'price_calculated' => 1000,
        'is_archived_snapshot' => true,
    ]);

    // Policy blocks update on archived items (is_archived_snapshot = true)
    $this->actingAs($this->admin)
        ->put(route('orders.items.update', [$this->order, $item]), ['quantity' => 3])
        ->assertForbidden();
});

test('manager can set price override on item', function (): void {
    $item = $this->order->items()->create([
        'type' => 'product',
        'name_snapshot' => 'Cards',
        'quantity' => 1,
        'price_calculated' => 1000,
    ]);

    $this->actingAs($this->manager)
        ->put(route('orders.items.update', [$this->order, $item]), ['price_override' => 750])
        ->assertRedirect();

    expect($item->refresh()->getRawOriginal('price_override'))->toBe(750);
});

// ─── Delete item ──────────────────────────────────────────────────────────────

test('manager can delete a non-archived item', function (): void {
    $item = $this->order->items()->create([
        'type' => 'product',
        'name_snapshot' => 'Cards',
        'quantity' => 1,
        'price_calculated' => 1000,
    ]);

    $this->actingAs($this->manager)
        ->delete(route('orders.items.destroy', [$this->order, $item]))
        ->assertRedirect();

    $this->assertDatabaseMissing('order_items', ['id' => $item->id]);
});

test('cannot delete archived item', function (): void {
    $item = $this->order->items()->create([
        'type' => 'product',
        'name_snapshot' => 'Old',
        'quantity' => 1,
        'price_calculated' => 1000,
        'is_archived_snapshot' => true,
    ]);

    $this->actingAs($this->admin)
        ->delete(route('orders.items.destroy', [$this->order, $item]))
        ->assertForbidden();
});

// ─── Reorder ─────────────────────────────────────────────────────────────────

test('manager can reorder items', function (): void {
    $i1 = $this->order->items()->create(['type' => 'product', 'name_snapshot' => 'A', 'quantity' => 1, 'price_calculated' => 100, 'sort_order' => 1]);
    $i2 = $this->order->items()->create(['type' => 'product', 'name_snapshot' => 'B', 'quantity' => 1, 'price_calculated' => 200, 'sort_order' => 2]);

    $this->actingAs($this->manager)
        ->post(route('orders.items.reorder', $this->order), [
            'items' => [
                ['id' => $i1->id, 'sort_order' => 2],
                ['id' => $i2->id, 'sort_order' => 1],
            ],
        ])
        ->assertRedirect();

    expect($i1->refresh()->sort_order)->toBe(2);
    expect($i2->refresh()->sort_order)->toBe(1);
});

// ─── Clients ─────────────────────────────────────────────────────────────────

test('manager can create a client via API', function (): void {
    $this->actingAs($this->manager)
        ->postJson(route('clients.store'), [
            'name' => 'Acme Corp',
            'phone' => '+380501234567',
            'company' => 'Acme',
        ])
        ->assertStatus(201)
        ->assertJsonFragment(['name' => 'Acme Corp']);

    $this->assertDatabaseHas('clients', ['name' => 'Acme Corp']);
});

test('designer cannot create a client', function (): void {
    $this->actingAs($this->designer)
        ->postJson(route('clients.store'), ['name' => 'Test'])
        ->assertForbidden();
});

test('client create requires name', function (): void {
    $response = $this->actingAs($this->admin)
        ->postJson(route('clients.store'), ['phone' => '+380501234567']);

    expect($response->status())->toBe(422);
    expect($response->json('errors'))->toHaveKey('name');
});
