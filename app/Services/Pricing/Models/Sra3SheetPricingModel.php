<?php

declare(strict_types=1);

namespace App\Services\Pricing\Models;

use App\Models\CustomItemDetail;
use App\Models\CustomItemService;
use App\Services\Pricing\Contracts\PricingModelInterface;

class Sra3SheetPricingModel implements PricingModelInterface
{
    public function calculate(CustomItemService $service, CustomItemDetail $detail): int
    {
        $sheets = (int) ceil($detail->print_quantity / $detail->units_per_sheet);

        return ($service->getAttributes()['price_snapshot'] ?? 0) * $sheets;
    }
}
