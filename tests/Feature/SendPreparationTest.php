<?php

declare(strict_types=1);

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->admin   = User::factory()->admin()->create();
    $this->manager = User::factory()->manager()->create();
    $this->designer = User::factory()->designer()->create();
});

test('admin can access send preparation page', function (): void {
    $this->actingAs($this->admin)
        ->get(route('send-preparation.index'))
        ->assertOk();
});

test('manager can access send preparation page', function (): void {
    $this->actingAs($this->manager)
        ->get(route('send-preparation.index'))
        ->assertOk();
});

test('designer cannot access send preparation page', function (): void {
    $this->actingAs($this->designer)
        ->get(route('send-preparation.index'))
        ->assertForbidden();
});

test('unauthenticated user is redirected', function (): void {
    $this->get(route('send-preparation.index'))
        ->assertRedirect();
});

test('marking order as sent via status controller triggers payroll', function (): void {
    $designer = User::factory()->designer()->create();
    $order    = Order::create([
        'number'         => 'ORD-2026-0001',
        'manager_id'     => $this->manager->id,
        'status'         => 'tosend',
        'payment_status' => 'unpaid',
    ]);

    $item = $order->items()->create([
        'type'             => 'custom',
        'name_snapshot'    => 'Business Cards',
        'quantity'         => 100,
        'price_calculated' => 5000,
        'sort_order'       => 1,
    ]);

    $item->customItemDetail()->create([
        'designer_id'     => $designer->id,
        'actual_quantity' => 0,
        'print_quantity'  => 0,
        'units_per_sheet' => 1,
    ]);

    $this->actingAs($this->manager)
        ->patch(route('orders.status.update', $order), ['status' => 'sent'])
        ->assertRedirect();

    expect($order->fresh()->status)->toBe('sent');
    expect(\App\Models\DesignerPayroll::where('designer_id', $designer->id)->exists())->toBeTrue();
});
