<?php

declare(strict_types=1);

use App\Models\CustomItemService;
use App\Models\CustomService;
use App\Models\CustomServicePrice;
use App\Models\Format;
use App\Models\Order;
use App\Models\Paper;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->admin   = User::factory()->create(['role' => 'admin', 'must_change_password' => false]);
    $this->manager = User::factory()->create(['role' => 'manager', 'must_change_password' => false]);
    $this->designer = User::factory()->create(['role' => 'designer', 'must_change_password' => false]);

    $this->order = Order::create([
        'number'         => 'ORD-2026-0001',
        'manager_id'     => $this->admin->id,
        'status'         => 'draft',
        'payment_status' => 'unpaid',
    ]);

    $this->format = Format::create([
        'name'                => 'A4',
        'width_mm'            => 210,
        'height_mm'           => 297,
        'units_per_sra3_sheet' => 2,
        'is_active'           => true,
    ]);

    $this->paper = Paper::create([
        'name'           => 'Glossy 130',
        'weight_gsm'     => '130',
        'price_per_sheet' => 500,
        'delivery_cost'  => 10000,
        'is_active'      => true,
    ]);
});

// ─── Pricing Models ───────────────────────────────────────────────────────────

test('per_size model returns price_snapshot × print_quantity', function (): void {
    $model   = new \App\Services\Pricing\Models\PerSizePricingModel();
    $service = new CustomItemService(['pricing_model_snapshot' => 'per_size', 'price_snapshot' => 200]);
    $detail  = new \App\Models\CustomItemDetail(['print_quantity' => 10, 'units_per_sheet' => 2]);

    expect($model->calculate($service, $detail))->toBe(2000);
});

test('sra3_sheet model charges per sheet not per copy', function (): void {
    $model   = new \App\Services\Pricing\Models\Sra3SheetPricingModel();
    $service = new CustomItemService(['pricing_model_snapshot' => 'sra3_sheet', 'price_snapshot' => 1000]);
    $detail  = new \App\Models\CustomItemDetail(['print_quantity' => 10, 'units_per_sheet' => 2]);

    // 10 copies / 2 per sheet = 5 sheets × 1000 = 5000
    expect($model->calculate($service, $detail))->toBe(5000);
});

test('per_unit model uses manual_quantity', function (): void {
    $model   = new \App\Services\Pricing\Models\PerUnitPricingModel();
    $service = new CustomItemService([
        'pricing_model_snapshot' => 'per_unit',
        'price_snapshot'         => 3000,
        'manual_quantity'        => 4,
    ]);
    $detail = new \App\Models\CustomItemDetail(['print_quantity' => 100, 'units_per_sheet' => 2]);

    expect($model->calculate($service, $detail))->toBe(12000);
});

test('per_unit with null manual_quantity returns zero', function (): void {
    $model   = new \App\Services\Pricing\Models\PerUnitPricingModel();
    $service = new CustomItemService(['pricing_model_snapshot' => 'per_unit', 'price_snapshot' => 3000]);
    $detail  = new \App\Models\CustomItemDetail(['print_quantity' => 100, 'units_per_sheet' => 2]);

    expect($model->calculate($service, $detail))->toBe(0);
});

// ─── PricingService ───────────────────────────────────────────────────────────

test('computePrintQuantity rounds up to next multiple of units_per_sheet', function (): void {
    $service = app(\App\Services\Pricing\PricingService::class);

    expect($service->computePrintQuantity(3, 2))->toBe(4);
    expect($service->computePrintQuantity(4, 2))->toBe(4);
    expect($service->computePrintQuantity(5, 2))->toBe(6);
    expect($service->computePrintQuantity(1, 4))->toBe(4);
});

test('resolveModel throws on unknown model', function (): void {
    $service = app(\App\Services\Pricing\PricingService::class);

    expect(fn () => $service->resolveModel('unknown_model'))
        ->toThrow(\InvalidArgumentException::class);
});

// ─── Create custom item ───────────────────────────────────────────────────────

test('manager can create a custom item', function (): void {
    $this->actingAs($this->manager)
        ->post(route('orders.custom-items.store', $this->order), [
            'format_id'       => $this->format->id,
            'paper_id'        => $this->paper->id,
            'actual_quantity' => 3,
            'name'            => 'Business Card',
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('order_items', [
        'order_id'      => $this->order->id,
        'type'          => 'custom',
        'name_snapshot' => 'Business Card',
        'quantity'      => 1,
    ]);

    $this->assertDatabaseHas('custom_item_details', [
        'actual_quantity' => 3,
        'print_quantity'  => 4,   // ceil(3/2) * 2 = 4
        'units_per_sheet' => 2,
        'format_id'       => $this->format->id,
        'paper_id'        => $this->paper->id,
    ]);
});

test('custom item defaults name to "Custom Item" when omitted', function (): void {
    $this->actingAs($this->admin)
        ->post(route('orders.custom-items.store', $this->order), [
            'format_id'       => $this->format->id,
            'paper_id'        => $this->paper->id,
            'actual_quantity' => 2,
        ]);

    $this->assertDatabaseHas('order_items', [
        'order_id'      => $this->order->id,
        'name_snapshot' => 'Custom Item',
    ]);
});

test('paper delivery cost is snapshotted on detail', function (): void {
    $this->actingAs($this->admin)
        ->post(route('orders.custom-items.store', $this->order), [
            'format_id'       => $this->format->id,
            'paper_id'        => $this->paper->id,
            'actual_quantity' => 2,
        ]);

    $this->assertDatabaseHas('custom_item_details', [
        'paper_delivery_cost' => 10000,
    ]);
});

test('price is calculated from paper cost on creation', function (): void {
    // 3 copies, 2up → 2 sheets × 500 kopecks = 1000 kopecks, no services
    $this->actingAs($this->admin)
        ->post(route('orders.custom-items.store', $this->order), [
            'format_id'       => $this->format->id,
            'paper_id'        => $this->paper->id,
            'actual_quantity' => 3,
        ]);

    $item = $this->order->items()->first();
    expect($item->getRawOriginal('price_calculated'))->toBe(1000);
});

test('default services are auto-attached on creation', function (): void {
    $defaultSvc = CustomService::create([
        'name'          => 'Lamination',
        'pricing_model' => 'per_size',
        'is_default'    => true,
        'is_active'     => true,
        'include_in_description' => false,
    ]);

    $this->actingAs($this->admin)
        ->post(route('orders.custom-items.store', $this->order), [
            'format_id'       => $this->format->id,
            'paper_id'        => $this->paper->id,
            'actual_quantity' => 2,
        ]);

    $item = $this->order->items()->first();
    $this->assertDatabaseHas('custom_item_services', [
        'order_item_id'     => $item->id,
        'custom_service_id' => $defaultSvc->id,
    ]);
});

test('order total is recalculated after custom item creation', function (): void {
    $this->actingAs($this->admin)
        ->post(route('orders.custom-items.store', $this->order), [
            'format_id'       => $this->format->id,
            'paper_id'        => $this->paper->id,
            'actual_quantity' => 4,
        ]);

    // 4 copies, 2up → 2 sheets × 500 = 1000
    expect($this->order->refresh()->getRawOriginal('total_calculated'))->toBeGreaterThan(0);
});

test('designer cannot create a custom item', function (): void {
    $this->actingAs($this->designer)
        ->post(route('orders.custom-items.store', $this->order), [
            'format_id'       => $this->format->id,
            'paper_id'        => $this->paper->id,
            'actual_quantity' => 2,
        ])
        ->assertForbidden();
});

test('store requires format_id and paper_id', function (): void {
    $this->actingAs($this->admin)
        ->post(route('orders.custom-items.store', $this->order), [
            'actual_quantity' => 2,
        ])
        ->assertSessionHasErrors(['format_id', 'paper_id']);
});

// ─── Update custom item ───────────────────────────────────────────────────────

test('manager can update a custom item', function (): void {
    $item = $this->order->items()->create([
        'type'             => 'custom',
        'name_snapshot'    => 'Old Name',
        'quantity'         => 1,
        'price_calculated' => 0,
        'sort_order'       => 1,
    ]);

    $item->customItemDetail()->create([
        'format_id'           => $this->format->id,
        'paper_id'            => $this->paper->id,
        'actual_quantity'     => 2,
        'print_quantity'      => 2,
        'units_per_sheet'     => 2,
        'paper_delivery_cost' => 10000,
    ]);

    $this->actingAs($this->manager)
        ->put(route('orders.custom-items.update', [$this->order, $item]), [
            'name'            => 'New Name',
            'actual_quantity' => 4,
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('order_items', ['id' => $item->id, 'name_snapshot' => 'New Name']);
    $this->assertDatabaseHas('custom_item_details', ['order_item_id' => $item->id, 'actual_quantity' => 4]);
});

// ─── Add / Remove service ─────────────────────────────────────────────────────

test('manager can add a service to a custom item', function (): void {
    $item = $this->order->items()->create([
        'type'             => 'custom',
        'name_snapshot'    => 'Card',
        'quantity'         => 1,
        'price_calculated' => 0,
        'sort_order'       => 1,
    ]);

    $detail = $item->customItemDetail()->create([
        'format_id'           => $this->format->id,
        'paper_id'            => $this->paper->id,
        'actual_quantity'     => 2,
        'print_quantity'      => 2,
        'units_per_sheet'     => 2,
        'paper_delivery_cost' => 10000,
    ]);

    $svc = CustomService::create([
        'name'          => 'UV Coating',
        'pricing_model' => 'per_size',
        'is_default'    => false,
        'is_active'     => true,
        'include_in_description' => false,
    ]);

    $this->actingAs($this->manager)
        ->post(route('orders.custom-items.services.store', [$this->order, $item]), [
            'custom_service_id' => $svc->id,
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('custom_item_services', [
        'order_item_id'     => $item->id,
        'custom_service_id' => $svc->id,
    ]);
});

test('manager can remove a service from a custom item', function (): void {
    $item = $this->order->items()->create([
        'type'             => 'custom',
        'name_snapshot'    => 'Card',
        'quantity'         => 1,
        'price_calculated' => 500,
        'sort_order'       => 1,
    ]);

    $item->customItemDetail()->create([
        'format_id'           => $this->format->id,
        'paper_id'            => $this->paper->id,
        'actual_quantity'     => 2,
        'print_quantity'      => 2,
        'units_per_sheet'     => 2,
        'paper_delivery_cost' => 10000,
    ]);

    $svc = CustomItemService::create([
        'order_item_id'          => $item->id,
        'service_name_snapshot'  => 'UV Coating',
        'pricing_model_snapshot' => 'per_size',
        'price_snapshot'         => 100,
        'calculated_cost'        => 200,
        'include_in_description' => false,
    ]);

    $this->actingAs($this->manager)
        ->delete(route('orders.custom-items.services.destroy', [$this->order, $item, $svc]))
        ->assertRedirect();

    $this->assertDatabaseMissing('custom_item_services', ['id' => $svc->id]);
});

test('service price uses format-specific price when available', function (): void {
    $svc = CustomService::create([
        'name'          => 'Lamination',
        'pricing_model' => 'per_size',
        'is_default'    => false,
        'is_active'     => true,
        'include_in_description' => false,
    ]);

    CustomServicePrice::create([
        'custom_service_id' => $svc->id,
        'format_id'         => $this->format->id,
        'price'             => 300,
    ]);

    $item = $this->order->items()->create([
        'type'             => 'custom',
        'name_snapshot'    => 'Card',
        'quantity'         => 1,
        'price_calculated' => 0,
        'sort_order'       => 1,
    ]);

    $item->customItemDetail()->create([
        'format_id'           => $this->format->id,
        'paper_id'            => $this->paper->id,
        'actual_quantity'     => 2,
        'print_quantity'      => 2,
        'units_per_sheet'     => 2,
        'paper_delivery_cost' => 10000,
    ]);

    $this->actingAs($this->admin)
        ->post(route('orders.custom-items.services.store', [$this->order, $item]), [
            'custom_service_id' => $svc->id,
        ]);

    $this->assertDatabaseHas('custom_item_services', [
        'order_item_id'  => $item->id,
        'price_snapshot' => 300,
        'calculated_cost' => 600,   // per_size: 300 × 2 copies = 600
    ]);
});
