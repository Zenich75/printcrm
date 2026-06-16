<?php

declare(strict_types=1);

namespace App\Services\Pricing\Models;

use App\Models\CustomItemDetail;
use App\Models\CustomItemService;
use App\Services\Pricing\Contracts\PricingModelInterface;

class TwoSidedPricingModel implements PricingModelInterface
{
    public function calculate(CustomItemService $service, CustomItemDetail $detail): int
    {
        // price_snapshot already set for the correct side when the service was attached
        return ($service->getAttributes()['price_snapshot'] ?? 0) * $detail->print_quantity;
    }
}
