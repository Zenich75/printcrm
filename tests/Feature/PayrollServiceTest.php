<?php

declare(strict_types=1);

use App\Models\DesignerPayroll;
use App\Models\Order;
use App\Models\User;
use App\Services\PayrollService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->admin    = User::factory()->admin()->create();
    $this->designer = User::factory()->designer()->create();
});

test('recordForOrder creates payroll entry for each designer item', function (): void {
    $order = Order::create([
        'number'         => 'ORD-2026-0001',
        'manager_id'     => $this->admin->id,
        'status'         => 'sent',
        'payment_status' => 'unpaid',
    ]);

    $item = $order->items()->create([
        'type'             => 'custom',
        'name_snapshot'    => 'Flyers',
        'quantity'         => 500,
        'price_calculated' => 20000,
        'sort_order'       => 1,
    ]);

    $item->customItemDetail()->create([
        'designer_id'     => $this->designer->id,
        'actual_quantity' => 0,
        'print_quantity'  => 0,
        'units_per_sheet' => 1,
    ]);

    app(PayrollService::class)->recordForOrder($order);

    expect(DesignerPayroll::where('designer_id', $this->designer->id)->exists())->toBeTrue();
});

test('recordForOrder skips items without a designer', function (): void {
    $order = Order::create([
        'number'         => 'ORD-2026-0001',
        'manager_id'     => $this->admin->id,
        'status'         => 'sent',
        'payment_status' => 'unpaid',
    ]);

    $item = $order->items()->create([
        'type'             => 'custom',
        'name_snapshot'    => 'Unassigned Item',
        'quantity'         => 100,
        'price_calculated' => 5000,
        'sort_order'       => 1,
    ]);

    $item->customItemDetail()->create([
        'designer_id'     => null,
        'actual_quantity' => 0,
        'print_quantity'  => 0,
        'units_per_sheet' => 1,
    ]);

    app(PayrollService::class)->recordForOrder($order);

    expect(DesignerPayroll::count())->toBe(0);
});

test('recordForOrder is idempotent for the same order item', function (): void {
    $order = Order::create([
        'number'         => 'ORD-2026-0001',
        'manager_id'     => $this->admin->id,
        'status'         => 'sent',
        'payment_status' => 'unpaid',
    ]);

    $item = $order->items()->create([
        'type'             => 'custom',
        'name_snapshot'    => 'Poster',
        'quantity'         => 50,
        'price_calculated' => 10000,
        'sort_order'       => 1,
    ]);

    $item->customItemDetail()->create([
        'designer_id'     => $this->designer->id,
        'actual_quantity' => 0,
        'print_quantity'  => 0,
        'units_per_sheet' => 1,
    ]);

    app(PayrollService::class)->recordForOrder($order);
    app(PayrollService::class)->recordForOrder($order);

    expect(DesignerPayroll::count())->toBe(1);
});

test('recordForOrder creates entry per designer across multiple items', function (): void {
    $designer2 = User::factory()->designer()->create();

    $order = Order::create([
        'number'         => 'ORD-2026-0001',
        'manager_id'     => $this->admin->id,
        'status'         => 'sent',
        'payment_status' => 'unpaid',
    ]);

    $item1 = $order->items()->create([
        'type' => 'custom', 'name_snapshot' => 'Card', 'quantity' => 1,
        'price_calculated' => 1000, 'sort_order' => 1,
    ]);
    $item1->customItemDetail()->create([
        'designer_id' => $this->designer->id,
        'actual_quantity' => 0, 'print_quantity' => 0, 'units_per_sheet' => 1,
    ]);

    $item2 = $order->items()->create([
        'type' => 'custom', 'name_snapshot' => 'Flyer', 'quantity' => 1,
        'price_calculated' => 2000, 'sort_order' => 2,
    ]);
    $item2->customItemDetail()->create([
        'designer_id' => $designer2->id,
        'actual_quantity' => 0, 'print_quantity' => 0, 'units_per_sheet' => 1,
    ]);

    app(PayrollService::class)->recordForOrder($order);

    expect(DesignerPayroll::count())->toBe(2);
});

test('admin can view payroll report page', function (): void {
    $this->actingAs($this->admin)
        ->get(route('admin.payroll.index'))
        ->assertOk();
});

test('non-admin cannot view payroll report', function (): void {
    $manager = User::factory()->manager()->create();

    $this->actingAs($manager)
        ->get(route('admin.payroll.index'))
        ->assertForbidden();
});
