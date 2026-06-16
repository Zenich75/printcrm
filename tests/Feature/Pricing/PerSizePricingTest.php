<?php

declare(strict_types=1);

use App\Models\CustomItemDetail;
use App\Models\CustomItemService;
use App\Services\Pricing\Models\PerSizePricingModel;

it('multiplies price by print quantity for per_size', function () {
    $detail = CustomItemDetail::factory()->make(['print_quantity' => 128, 'units_per_sheet' => 8]);
    $svc    = CustomItemService::factory()->make(['pricing_model_snapshot' => 'per_size', 'price_snapshot' => 200]);

    expect((new PerSizePricingModel)->calculate($svc, $detail))->toBe(25600);
});

it('returns zero when print quantity is zero', function () {
    $detail = CustomItemDetail::factory()->make(['print_quantity' => 0, 'units_per_sheet' => 8]);
    $svc    = CustomItemService::factory()->make(['pricing_model_snapshot' => 'per_size', 'price_snapshot' => 200]);

    expect((new PerSizePricingModel)->calculate($svc, $detail))->toBe(0);
});

it('returns zero when price snapshot is zero', function () {
    $detail = CustomItemDetail::factory()->make(['print_quantity' => 100, 'units_per_sheet' => 8]);
    $svc    = CustomItemService::factory()->make(['pricing_model_snapshot' => 'per_size', 'price_snapshot' => 0]);

    expect((new PerSizePricingModel)->calculate($svc, $detail))->toBe(0);
});
