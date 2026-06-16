<?php

declare(strict_types=1);

use App\Models\CustomItemDetail;
use App\Models\CustomItemService;
use App\Services\Pricing\Models\TwoSidedPricingModel;

it('uses side price multiplied by print quantity', function () {
    $detail = CustomItemDetail::factory()->make(['print_quantity' => 128, 'units_per_sheet' => 8]);
    $svc    = CustomItemService::factory()->make(['pricing_model_snapshot' => 'two_sided', 'price_snapshot' => 300]);

    expect((new TwoSidedPricingModel)->calculate($svc, $detail))->toBe(38400);
});

it('treats front and back side prices independently', function () {
    $detail   = CustomItemDetail::factory()->make(['print_quantity' => 64, 'units_per_sheet' => 8]);
    $frontSvc = CustomItemService::factory()->make(['pricing_model_snapshot' => 'two_sided', 'price_snapshot' => 200]);
    $backSvc  = CustomItemService::factory()->make(['pricing_model_snapshot' => 'two_sided', 'price_snapshot' => 150]);

    $model = new TwoSidedPricingModel;

    expect($model->calculate($frontSvc, $detail))->toBe(12800);
    expect($model->calculate($backSvc, $detail))->toBe(9600);
});

it('returns zero when price is zero', function () {
    $detail = CustomItemDetail::factory()->make(['print_quantity' => 128, 'units_per_sheet' => 8]);
    $svc    = CustomItemService::factory()->make(['pricing_model_snapshot' => 'two_sided', 'price_snapshot' => 0]);

    expect((new TwoSidedPricingModel)->calculate($svc, $detail))->toBe(0);
});
