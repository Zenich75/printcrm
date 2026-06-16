<?php

declare(strict_types=1);

use App\Models\CustomService;
use App\Models\CustomServicePrice;
use App\Models\Format;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Paper;
use App\Models\Product;
use App\Models\TemplateService;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->admin = User::factory()->create(['role' => 'admin', 'must_change_password' => false]);
    $this->manager = User::factory()->create(['role' => 'manager', 'must_change_password' => false]);
});

// ─── Products ───────────────────────────────────────────────────────────────

test('admin can view products index', function (): void {
    $this->actingAs($this->admin)
        ->get(route('admin.products.index'))
        ->assertOk();
});

test('non-admin cannot access products index', function (): void {
    $this->actingAs($this->manager)
        ->get(route('admin.products.index'))
        ->assertForbidden();
});

test('admin can create a product', function (): void {
    $this->actingAs($this->admin)
        ->post(route('admin.products.store'), [
            'name' => 'Business Cards',
            'sku' => 'BC-001',
            'price' => 5000,
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('products', ['name' => 'Business Cards', 'sku' => 'BC-001', 'price' => 5000]);
});

test('admin can update a product', function (): void {
    $product = Product::create(['name' => 'Old Name', 'sku' => null, 'price' => 1000, 'is_active' => true]);

    $this->actingAs($this->admin)
        ->put(route('admin.products.update', $product), [
            'name' => 'New Name',
            'sku' => 'NEW-001',
            'price' => 2000,
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('products', ['id' => $product->id, 'name' => 'New Name', 'price' => 2000]);
});

test('admin can archive a product and marks order items', function (): void {
    $product = Product::create(['name' => 'Flyer', 'price' => 500, 'is_active' => true]);
    $order = Order::create(['number' => 'ORD-001', 'manager_id' => $this->admin->id, 'status' => 'draft', 'payment_status' => 'unpaid']);
    $orderItem = OrderItem::create(['order_id' => $order->id, 'type' => 'product', 'product_id' => $product->id, 'name_snapshot' => 'Flyer', 'quantity' => 1, 'price_calculated' => 500, 'is_archived_snapshot' => false]);

    $this->actingAs($this->admin)
        ->post(route('admin.products.archive', $product))
        ->assertRedirect();

    $product->refresh();
    expect($product->archived_at)->not->toBeNull();
    expect($product->is_active)->toBeFalse();
    expect($orderItem->refresh()->is_archived_snapshot)->toBeTrue();
});

test('admin can restore a product', function (): void {
    $product = Product::create(['name' => 'Flyer', 'price' => 500, 'is_active' => false, 'archived_at' => now()]);

    $this->actingAs($this->admin)
        ->post(route('admin.products.restore', $product))
        ->assertRedirect();

    $product->refresh();
    expect($product->archived_at)->toBeNull();
    expect($product->is_active)->toBeTrue();
});

// ─── Papers ─────────────────────────────────────────────────────────────────

test('admin can create a paper', function (): void {
    $this->actingAs($this->admin)
        ->post(route('admin.papers.store'), [
            'name' => 'Coated 130gsm',
            'weight_gsm' => '130',
            'price_per_sheet' => 200,
            'delivery_cost' => 10000,
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('papers', ['name' => 'Coated 130gsm', 'weight_gsm' => '130']);
});

test('admin can archive and restore a paper', function (): void {
    $paper = Paper::create(['name' => 'Matte 170gsm', 'weight_gsm' => 170, 'price_per_sheet' => 300, 'delivery_cost' => 5000, 'is_active' => true]);

    $this->actingAs($this->admin)->post(route('admin.papers.archive', $paper))->assertRedirect();
    expect($paper->refresh()->archived_at)->not->toBeNull();

    $this->actingAs($this->admin)->post(route('admin.papers.restore', $paper))->assertRedirect();
    expect($paper->refresh()->archived_at)->toBeNull();
});

// ─── Formats ────────────────────────────────────────────────────────────────

test('admin can create a format', function (): void {
    $this->actingAs($this->admin)
        ->post(route('admin.formats.store'), [
            'name' => 'A4',
            'width_mm' => 210,
            'height_mm' => 297,
            'units_per_sra3_sheet' => 2,
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('formats', ['name' => 'A4', 'width_mm' => 210, 'height_mm' => 297]);
});

test('admin can update a format', function (): void {
    $format = Format::create(['name' => 'A5', 'width_mm' => 148, 'height_mm' => 210, 'units_per_sra3_sheet' => 4, 'is_active' => true]);

    $this->actingAs($this->admin)
        ->put(route('admin.formats.update', $format), [
            'name' => 'A5 Updated',
            'width_mm' => 148,
            'height_mm' => 210,
            'units_per_sra3_sheet' => 4,
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('formats', ['id' => $format->id, 'name' => 'A5 Updated']);
});

// ─── Template Services ───────────────────────────────────────────────────────

test('admin can create a template service', function (): void {
    $this->actingAs($this->admin)
        ->post(route('admin.template-services.store'), [
            'name' => 'Logo Design',
            'price' => 50000,
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('template_services', ['name' => 'Logo Design', 'price' => 50000]);
});

test('admin can archive template service and marks order items', function (): void {
    $service = TemplateService::create(['name' => 'Layout', 'price' => 10000, 'is_active' => true]);
    $order = Order::create(['number' => 'ORD-002', 'manager_id' => $this->admin->id, 'status' => 'draft', 'payment_status' => 'unpaid']);
    $orderItem = OrderItem::create(['order_id' => $order->id, 'type' => 'template', 'template_service_id' => $service->id, 'name_snapshot' => 'Layout', 'quantity' => 1, 'price_calculated' => 10000, 'is_archived_snapshot' => false]);

    $this->actingAs($this->admin)->post(route('admin.template-services.archive', $service))->assertRedirect();

    expect($service->refresh()->archived_at)->not->toBeNull();
    expect($orderItem->refresh()->is_archived_snapshot)->toBeTrue();
});

// ─── Custom Services ─────────────────────────────────────────────────────────

test('admin can create a custom service', function (): void {
    $this->actingAs($this->admin)
        ->post(route('admin.custom-services.store'), [
            'name' => 'Lamination',
            'pricing_model' => 'per_size',
            'is_default' => false,
            'include_in_description' => true,
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('custom_services', ['name' => 'Lamination', 'pricing_model' => 'per_size']);
});

test('admin can add a price to a custom service', function (): void {
    $service = CustomService::create(['name' => 'Cutting', 'pricing_model' => 'per_size', 'is_default' => false, 'include_in_description' => false, 'is_active' => true]);
    $format = Format::create(['name' => 'A3', 'width_mm' => 297, 'height_mm' => 420, 'units_per_sra3_sheet' => 1, 'is_active' => true]);

    $this->actingAs($this->admin)
        ->post(route('admin.custom-services.prices.store', $service), [
            'format_id' => $format->id,
            'side' => 'long',
            'price' => 1500,
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('custom_service_prices', ['custom_service_id' => $service->id, 'format_id' => $format->id, 'price' => 1500]);
});

test('admin can remove a price from a custom service', function (): void {
    $service = CustomService::create(['name' => 'Cutting', 'pricing_model' => 'per_size', 'is_default' => false, 'include_in_description' => false, 'is_active' => true]);
    $format = Format::create(['name' => 'A3-test', 'width_mm' => 297, 'height_mm' => 420, 'units_per_sra3_sheet' => 1, 'is_active' => true]);
    $price = CustomServicePrice::create(['custom_service_id' => $service->id, 'format_id' => $format->id, 'side' => null, 'price' => 2000]);

    $this->actingAs($this->admin)
        ->delete(route('admin.custom-services.prices.destroy', [$service, $price]))
        ->assertRedirect();

    $this->assertDatabaseMissing('custom_service_prices', ['id' => $price->id]);
});
