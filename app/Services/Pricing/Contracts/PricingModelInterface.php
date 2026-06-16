<?php

declare(strict_types=1);

namespace App\Services\Pricing\Contracts;

use App\Models\CustomItemDetail;
use App\Models\CustomItemService;

interface PricingModelInterface
{
    /** Returns cost in kopecks (integer). Both inputs are raw kopeck integers. */
    public function calculate(CustomItemService $service, CustomItemDetail $detail): int;
}
