<?php

declare(strict_types=1);

use App\Models\CustomItemDetail;
use App\Models\CustomItemService;
use App\Services\Pricing\Models\Sra3SheetPricingModel;

it('charges per sheet not per unit', function () {
    // 128 units / 8 per sheet = 16 sheets
    $detail = CustomItemDetail::factory()->make(['print_quantity' => 128, 'units_per_sheet' => 8]);
    $svc    = CustomItemService::factory()->make(['pricing_model_snapshot' => 'sra3_sheet', 'price_snapshot' => 500]);

    expect((new Sra3SheetPricingModel)->calculate($svc, $detail))->toBe(8000); // 500 × 16
});

it('rounds up to the next sheet for partial sheets', function () {
    // 9 units / 8 per sheet = 2 sheets (rounded up)
    $detail = CustomItemDetail::factory()->make(['print_quantity' => 9, 'units_per_sheet' => 8]);
    $svc    = CustomItemService::factory()->make(['pricing_model_snapshot' => 'sra3_sheet', 'price_snapshot' => 500]);

    expect((new Sra3SheetPricingModel)->calculate($svc, $detail))->toBe(1000); // 500 × 2
});

it('returns zero when price is zero', function () {
    $detail = CustomItemDetail::factory()->make(['print_quantity' => 128, 'units_per_sheet' => 8]);
    $svc    = CustomItemService::factory()->make(['pricing_model_snapshot' => 'sra3_sheet', 'price_snapshot' => 0]);

    expect((new Sra3SheetPricingModel)->calculate($svc, $detail))->toBe(0);
});
