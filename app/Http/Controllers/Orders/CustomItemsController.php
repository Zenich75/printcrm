<?php

declare(strict_types=1);

namespace App\Http\Controllers\Orders;

use App\Http\Controllers\Controller;
use App\Http\Requests\Orders\StoreCustomItemRequest;
use App\Http\Requests\Orders\UpdateCustomItemRequest;
use App\Models\CustomItemDetail;
use App\Models\CustomItemService;
use App\Models\CustomService;
use App\Models\CustomServicePrice;
use App\Models\Format;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Paper;
use App\Services\OrderTotalService;
use App\Services\Pricing\PricingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CustomItemsController extends Controller
{
    public function store(StoreCustomItemRequest $request, Order $order, PricingService $pricing, OrderTotalService $totals): RedirectResponse
    {
        $this->authorize('update', $order);

        $format   = Format::findOrFail($request->format_id);
        $paper    = Paper::findOrFail($request->paper_id);
        $printQty = $pricing->computePrintQuantity($request->actual_quantity, $format->units_per_sra3_sheet);

        DB::transaction(function () use ($request, $order, $format, $paper, $printQty, $pricing): void {
            $item = $order->items()->create([
                'type'             => 'custom',
                'name_snapshot'    => $request->name ?? 'Custom Item',
                'quantity'         => 1,
                'price_calculated' => 0,
                'sort_order'       => ($order->items()->max('sort_order') ?? 0) + 1,
            ]);

            $detail = $item->customItemDetail()->create([
                'format_id'           => $format->id,
                'paper_id'            => $paper->id,
                'actual_quantity'     => $request->actual_quantity,
                'print_quantity'      => $printQty,
                'units_per_sheet'     => $format->units_per_sra3_sheet,
                'designer_id'         => $request->designer_id,
                'paper_delivery_cost' => $paper->getRawOriginal('delivery_cost'),
                'client_description'  => $request->client_description,
            ]);

            CustomService::default()->active()->with('prices')->get()
                ->each(fn (CustomService $svc) => $this->attachService($item, $detail, $svc, null, null));

            $detail->refresh();
            $price = $pricing->calculateCustomItem($detail);
            $item->update(['price_calculated' => $price]);
        });

        $totals->recalculate($order);

        return back()->with('success', 'Custom item added.');
    }

    public function update(UpdateCustomItemRequest $request, Order $order, OrderItem $item, PricingService $pricing, OrderTotalService $totals): RedirectResponse
    {
        $this->authorize('update', $item);

        $format   = Format::findOrFail($request->format_id ?? $item->customItemDetail->format_id);
        $paper    = Paper::findOrFail($request->paper_id ?? $item->customItemDetail->paper_id);
        $printQty = $pricing->computePrintQuantity(
            $request->actual_quantity ?? $item->customItemDetail->actual_quantity,
            $format->units_per_sra3_sheet
        );

        DB::transaction(function () use ($request, $item, $format, $paper, $printQty, $pricing): void {
            $item->update([
                'name_snapshot'  => $request->name ?? $item->name_snapshot,
                'price_override' => $request->price_override,
            ]);

            $item->customItemDetail->update([
                'format_id'           => $format->id,
                'paper_id'            => $paper->id,
                'actual_quantity'     => $request->actual_quantity ?? $item->customItemDetail->actual_quantity,
                'print_quantity'      => $printQty,
                'units_per_sheet'     => $format->units_per_sra3_sheet,
                'designer_id'         => $request->designer_id ?? $item->customItemDetail->designer_id,
                'paper_delivery_cost' => $paper->getRawOriginal('delivery_cost'),
                'client_description'  => $request->client_description ?? $item->customItemDetail->client_description,
            ]);

            $item->customItemDetail->refresh();

            $item->customItemServices->each(function (CustomItemService $svc) use ($item, $pricing): void {
                $cost = $pricing->resolveModel($svc->pricing_model_snapshot)
                    ->calculate($svc, $item->customItemDetail);
                $svc->update(['calculated_cost' => $cost]);
            });

            $price = $pricing->calculateCustomItem($item->customItemDetail->refresh());
            $item->update(['price_calculated' => $price]);
        });

        $totals->recalculate($order);

        return back();
    }

    public function addService(Request $request, Order $order, OrderItem $item, PricingService $pricing, OrderTotalService $totals): RedirectResponse
    {
        $this->authorize('update', $item);

        $request->validate([
            'custom_service_id' => ['required', 'exists:custom_services,id'],
            'side'              => ['nullable', 'in:front,back'],
            'manual_quantity'   => ['nullable', 'integer', 'min:1'],
        ]);

        $svc = CustomService::findOrFail($request->custom_service_id);
        $this->attachService($item, $item->customItemDetail, $svc, $request->side, $request->manual_quantity);

        $price = $pricing->calculateCustomItem($item->customItemDetail->refresh());
        $item->update(['price_calculated' => $price]);
        $totals->recalculate($order);

        return back();
    }

    public function removeService(Order $order, OrderItem $item, CustomItemService $service, PricingService $pricing, OrderTotalService $totals): RedirectResponse
    {
        $this->authorize('update', $item);

        $service->delete();

        $price = $pricing->calculateCustomItem($item->customItemDetail->refresh());
        $item->update(['price_calculated' => $price]);
        $totals->recalculate($order);

        return back();
    }

    private function attachService(OrderItem $item, CustomItemDetail $detail, CustomService $svc, ?string $side, ?int $manualQty): void
    {
        $formatIndependent = in_array($svc->pricing_model, ['sra3_sheet', 'per_unit']);

        $priceRow = CustomServicePrice::where('custom_service_id', $svc->id)
            ->where('pricing_model', $svc->pricing_model)
            ->when(! $formatIndependent, fn ($q) => $q->where('format_id', $detail->format_id))
            ->when($side, fn ($q) => $q->where('side', $side))
            ->first();

        $priceKopecks = $priceRow?->getRawOriginal('price') ?? 0;

        $detail->refresh();

        $cost = app(PricingService::class)->resolveModel($svc->pricing_model)
            ->calculate(new CustomItemService([
                'pricing_model_snapshot' => $svc->pricing_model,
                'price_snapshot'         => $priceKopecks,
                'manual_quantity'        => $manualQty,
            ]), $detail);

        $item->customItemServices()->create([
            'custom_service_id'      => $svc->id,
            'service_name_snapshot'  => $svc->name,
            'pricing_model_snapshot' => $svc->pricing_model,
            'price_snapshot'         => $priceKopecks,
            'manual_quantity'        => $manualQty,
            'calculated_cost'        => $cost,
            'include_in_description' => $svc->include_in_description,
        ]);
    }
}
