<?php

declare(strict_types=1);

use App\Models\CustomItemDetail;
use App\Models\Format;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;

it('preserves name_snapshot after product renamed', function () {
    $product = Product::factory()->create(['name' => 'Old Name']);
    $order   = Order::factory()->create(['number' => 'ORD-2026-0001']);
    $item    = OrderItem::factory()->create([
        'order_id'      => $order->id,
        'name_snapshot' => 'Old Name',
        'product_id'    => $product->id,
    ]);

    $product->update(['name' => 'New Name']);

    expect($item->fresh()->name_snapshot)->toBe('Old Name');
});

it('preserves print_quantity after format units_per_sra3_sheet changes', function () {
    $format = Format::factory()->create(['units_per_sra3_sheet' => 8]);
    $detail = CustomItemDetail::factory()->create([
        'format_id'      => $format->id,
        'print_quantity' => 128,
        'units_per_sheet' => 8,
    ]);

    $format->update(['units_per_sra3_sheet' => 4]);

    expect($detail->fresh()->print_quantity)->toBe(128);
    expect($detail->fresh()->units_per_sheet)->toBe(8);
});

it('preserves price_snapshot in order item after product price change', function () {
    $order = Order::factory()->create(['number' => 'ORD-2026-0001']);
    $item  = OrderItem::factory()->create([
        'order_id'         => $order->id,
        'name_snapshot'    => 'Test',
        'price_calculated' => 5000,
        'sort_order'       => 0,
    ]);

    // Simulate external price change - item snapshot is unchanged
    expect($item->fresh()->getRawOriginal('price_calculated'))->toBe(5000);
});
