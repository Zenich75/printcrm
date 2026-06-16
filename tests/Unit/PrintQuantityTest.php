<?php

declare(strict_types=1);

use App\Services\Pricing\PricingService;

it('leaves exact multiples unchanged', function () {
    expect((new PricingService)->computePrintQuantity(120, 8))->toBe(120);
});

it('rounds up to next multiple', function () {
    expect((new PricingService)->computePrintQuantity(121, 8))->toBe(128);
});

it('rounds single unit up to a full sheet', function () {
    expect((new PricingService)->computePrintQuantity(1, 8))->toBe(8);
});

it('handles large quantities', function () {
    expect((new PricingService)->computePrintQuantity(1001, 8))->toBe(1008);
});

it('returns exact quantity when units per sheet is 1', function () {
    expect((new PricingService)->computePrintQuantity(37, 1))->toBe(37);
});
