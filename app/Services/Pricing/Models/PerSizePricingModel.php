<?php

declare(strict_types=1);

namespace App\Services\Pricing\Models;

use App\Models\CustomItemDetail;
use App\Models\CustomItemService;
use App\Services\Pricing\Contracts\PricingModelInterface;

class PerSizePricingModel implements PricingModelInterface
{
    public function calculate(CustomItemService $service, CustomItemDetail $detail): int
    {
        return ($service->getAttributes()['price_snapshot'] ?? 0) * $detail->print_quantity;
    }
}
