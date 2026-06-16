<?php

declare(strict_types=1);

namespace App\Services\Pricing;

use App\Models\CustomItemDetail;
use App\Models\CustomItemService;
use App\Models\CustomService;
use App\Models\CustomServicePrice;
use App\Models\Format;
use App\Models\Paper;
use App\Services\Pricing\Contracts\PricingModelInterface;
use App\Services\Pricing\Models\PerSizePricingModel;
use App\Services\Pricing\Models\PerUnitPricingModel;
use App\Services\Pricing\Models\Sra3SheetPricingModel;
use App\Services\Pricing\Models\TwoSidedPricingModel;
use InvalidArgumentException;

class PricingService
{
    public function computePrintQuantity(int $actualQty, int $unitsPerSheet): int
    {
        return (int) ceil($actualQty / $unitsPerSheet) * $unitsPerSheet;
    }

    public function calculateCustomItem(CustomItemDetail $detail): int
    {
        return $this->calculatePaperCost($detail) + $this->calculateServicesCost($detail);
    }

    public function calculatePaperCost(CustomItemDetail $detail): int
    {
        $detail->loadMissing('paper');
        $sheets = (int) ceil($detail->print_quantity / $detail->units_per_sheet);

        return $sheets * (int) ($detail->paper?->getRawOriginal('price_per_sheet') ?? 0);
    }

    public function calculateServicesCost(CustomItemDetail $detail): int
    {
        $detail->loadMissing('orderItem.customItemServices');

        return (int) $detail->orderItem->customItemServices->sum(
            fn (CustomItemService $s) => $this->resolveModel($s->pricing_model_snapshot)->calculate($s, $detail)
        );
    }

    /** Preview price before saving — backend is always authoritative. */
    public function previewPrice(int $actualQty, int $formatId, int $paperId, array $serviceIds): int
    {
        $format   = Format::findOrFail($formatId);
        $paper    = Paper::findOrFail($paperId);
        $printQty = $this->computePrintQuantity($actualQty, $format->units_per_sra3_sheet);
        $sheets   = (int) ceil($printQty / $format->units_per_sra3_sheet);
        $paperCost = $sheets * (int) $paper->getRawOriginal('price_per_sheet');

        $servicesCost = 0;

        if (! empty($serviceIds)) {
            $tempDetail = new CustomItemDetail([
                'print_quantity'  => $printQty,
                'units_per_sheet' => $format->units_per_sra3_sheet,
            ]);

            foreach ($serviceIds as $serviceId) {
                $service          = CustomService::findOrFail($serviceId);
                $pricingModel     = $service->pricing_model;
                $formatIndependent = in_array($pricingModel, ['sra3_sheet', 'per_unit']);
                $priceRow         = CustomServicePrice::where('custom_service_id', $serviceId)
                    ->where('pricing_model', $pricingModel)
                    ->when(! $formatIndependent, fn ($q) => $q->where('format_id', $formatId))
                    ->first();
                $priceKopecks = $priceRow?->getRawOriginal('price') ?? 0;
                $tempService     = new CustomItemService([
                    'pricing_model_snapshot' => $pricingModel,
                    'price_snapshot'         => $priceKopecks,
                    'manual_quantity'        => null,
                ]);
                $servicesCost += $this->resolveModel($pricingModel)->calculate($tempService, $tempDetail);
            }
        }

        return $paperCost + $servicesCost;
    }

    public function resolveModel(string $model): PricingModelInterface
    {
        return match ($model) {
            'per_size'   => new PerSizePricingModel(),
            'two_sided'  => new TwoSidedPricingModel(),
            'sra3_sheet' => new Sra3SheetPricingModel(),
            'per_unit'   => new PerUnitPricingModel(),
            default      => throw new InvalidArgumentException("Unknown pricing model: {$model}"),
        };
    }
}
