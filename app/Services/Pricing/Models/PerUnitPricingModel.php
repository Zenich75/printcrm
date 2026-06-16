<?php

declare(strict_types=1);

namespace App\Services\Pricing\Models;

use App\Models\CustomItemDetail;
use App\Models\CustomItemService;
use App\Services\Pricing\Contracts\PricingModelInterface;

class PerUnitPricingModel implements PricingModelInterface
{
    public function calculate(CustomItemService $service, CustomItemDetail $detail): int
    {
        return ($service->getAttributes()['price_snapshot'] ?? 0) * ($service->manual_quantity ?? 0);
    }
}
