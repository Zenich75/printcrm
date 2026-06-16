<?php

declare(strict_types=1);

use App\Models\CustomItemDetail;
use App\Models\CustomItemService;
use App\Services\Pricing\Models\PerUnitPricingModel;

it('multiplies price by manual quantity', function () {
    $detail = CustomItemDetail::factory()->make();
    $svc    = CustomItemService::factory()->make([
        'pricing_model_snapshot' => 'per_unit',
        'price_snapshot'         => 100,
        'manual_quantity'        => 50,
    ]);

    expect((new PerUnitPricingModel)->calculate($svc, $detail))->toBe(5000);
});

it('returns zero when manual_quantity is null', function () {
    $detail = CustomItemDetail::factory()->make();
    $svc    = CustomItemService::factory()->make([
        'pricing_model_snapshot' => 'per_unit',
        'price_snapshot'         => 100,
        'manual_quantity'        => null,
    ]);

    expect((new PerUnitPricingModel)->calculate($svc, $detail))->toBe(0);
});

it('returns zero when manual_quantity is zero', function () {
    $detail = CustomItemDetail::factory()->make();
    $svc    = CustomItemService::factory()->make([
        'pricing_model_snapshot' => 'per_unit',
        'price_snapshot'         => 100,
        'manual_quantity'        => 0,
    ]);

    expect((new PerUnitPricingModel)->calculate($svc, $detail))->toBe(0);
});
