<?php

declare(strict_types=1);

namespace App\Livewire\Orders\Items;

use App\Models\CustomItemDetail;
use App\Models\CustomItemService;
use App\Models\CustomService;
use App\Models\CustomServicePrice;
use App\Models\Format;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Paper;
use App\Models\User;
use App\Services\OrderTotalService;
use App\Services\Pricing\PricingService;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Livewire\Component;

class CustomItemForm extends Component
{
    public Order $order;

    public ?OrderItem $item = null;

    public string $name = '';

    public int $actualQuantity = 1;

    public ?int $formatId = null;

    public ?int $paperId = null;

    public ?int $designerId = null;

    public string $clientDescription = '';

    public ?int $priceOverride = null;

    /** @var array<int, int> */
    public array $selectedServiceIds = [];

    public int $priceCalculated = 0;

    public int $printQuantity = 0;

    // Add service modal state
    public bool $showAddService = false;

    public ?int $addServiceId = null;

    public ?string $addServiceSide = null;

    public ?int $addServiceManualQty = null;

    public function mount(): void
    {
        if ($this->item !== null) {
            $detail = $this->item->customItemDetail;
            $this->name              = $this->item->name_snapshot;
            $this->actualQuantity    = $detail?->actual_quantity ?? 1;
            $this->formatId          = $detail?->format_id;
            $this->paperId           = $detail?->paper_id;
            $this->designerId        = $detail?->designer_id;
            $this->clientDescription = $detail?->client_description ?? '';
            $this->priceOverride     = $this->item->getRawOriginal('price_override');
            $this->priceCalculated   = $this->item->getRawOriginal('price_calculated');
            $this->printQuantity     = $detail?->print_quantity ?? 0;
        }
    }

    public function updatedFormatId(): void
    {
        $this->recalculate();
    }

    public function updatedPaperId(): void
    {
        $this->recalculate();
    }

    public function updatedActualQuantity(): void
    {
        $this->recalculate();
    }

    public function recalculate(): void
    {
        if ($this->formatId && $this->paperId && $this->actualQuantity > 0) {
            $pricing = app(PricingService::class);

            $serviceIds = $this->item !== null
                ? $this->item->customItemServices->pluck('custom_service_id')->toArray()
                : $this->selectedServiceIds;

            $this->priceCalculated = $pricing->previewPrice(
                $this->actualQuantity,
                $this->formatId,
                $this->paperId,
                $serviceIds
            );

            $format              = Format::find($this->formatId);
            $this->printQuantity = $format
                ? $pricing->computePrintQuantity($this->actualQuantity, $format->units_per_sra3_sheet)
                : 0;
        }
    }

    public function addService(): void
    {
        $this->authorize('update', $this->order);

        $this->validate([
            'addServiceId'        => ['required', 'exists:custom_services,id'],
            'addServiceSide'      => ['nullable', 'in:front,back'],
            'addServiceManualQty' => ['nullable', 'integer', 'min:1'],
        ]);

        if ($this->item !== null) {
            $svc = CustomService::findOrFail($this->addServiceId);
            $this->attachServiceToItem(
                $this->item,
                $this->item->customItemDetail,
                $svc,
                $this->addServiceSide,
                $this->addServiceManualQty
            );

            $price = app(PricingService::class)->calculateCustomItem($this->item->customItemDetail->refresh());
            $this->item->update(['price_calculated' => $price]);
            app(OrderTotalService::class)->recalculate($this->order);
        } elseif (! in_array($this->addServiceId, $this->selectedServiceIds, true)) {
            $this->selectedServiceIds[] = $this->addServiceId;
        }

        $this->reset(['addServiceId', 'addServiceSide', 'addServiceManualQty', 'showAddService']);
        $this->recalculate();
    }

    public function removeService(int $customItemServiceId): void
    {
        $this->authorize('update', $this->order);

        if ($this->item !== null) {
            $service = CustomItemService::findOrFail($customItemServiceId);
            $service->delete();

            $price = app(PricingService::class)->calculateCustomItem($this->item->customItemDetail->refresh());
            $this->item->update(['price_calculated' => $price]);
            app(OrderTotalService::class)->recalculate($this->order);
        } else {
            $this->selectedServiceIds = array_values(
                array_filter($this->selectedServiceIds, fn ($id) => $id !== $customItemServiceId)
            );
        }

        $this->recalculate();
    }

    public function save(): void
    {
        $this->authorize('update', $this->order);

        $this->validate([
            'name'               => ['nullable', 'string', 'max:255'],
            'formatId'           => ['required', 'exists:formats,id'],
            'paperId'            => ['required', 'exists:papers,id'],
            'actualQuantity'     => ['required', 'integer', 'min:1'],
            'designerId'         => ['nullable', 'exists:users,id'],
            'clientDescription'  => ['nullable', 'string', 'max:1000'],
            'priceOverride'      => ['nullable', 'integer', 'min:0'],
        ]);

        $pricing  = app(PricingService::class);
        $format   = Format::findOrFail($this->formatId);
        $paper    = Paper::findOrFail($this->paperId);
        $printQty = $pricing->computePrintQuantity($this->actualQuantity, $format->units_per_sra3_sheet);

        DB::transaction(function () use ($pricing, $format, $paper, $printQty): void {
            if ($this->item === null) {
                $item = $this->order->items()->create([
                    'type'             => 'custom',
                    'name_snapshot'    => $this->name ?: 'Custom Item',
                    'quantity'         => 1,
                    'price_calculated' => 0,
                    'sort_order'       => ($this->order->items()->max('sort_order') ?? 0) + 1,
                ]);

                $detail = $item->customItemDetail()->create([
                    'format_id'           => $format->id,
                    'paper_id'            => $paper->id,
                    'actual_quantity'     => $this->actualQuantity,
                    'print_quantity'      => $printQty,
                    'units_per_sheet'     => $format->units_per_sra3_sheet,
                    'designer_id'         => $this->designerId,
                    'paper_delivery_cost' => $paper->getRawOriginal('delivery_cost'),
                    'client_description'  => $this->clientDescription ?: null,
                ]);

                // Auto-attach default services
                CustomService::default()->active()->with('prices')->get()
                    ->each(fn (CustomService $svc) => $this->attachServiceToItem($item, $detail, $svc, null, null));

                // Attach any additional selected services
                foreach ($this->selectedServiceIds as $serviceId) {
                    $svc = CustomService::find($serviceId);
                    if ($svc && ! CustomService::default()->where('id', $serviceId)->exists()) {
                        $this->attachServiceToItem($item, $detail, $svc, null, null);
                    }
                }

                $detail->refresh();
                $price = $pricing->calculateCustomItem($detail);
                $item->update(['price_calculated' => $price]);
            } else {
                $this->item->update([
                    'name_snapshot'  => $this->name ?: $this->item->name_snapshot,
                    'price_override' => $this->priceOverride,
                ]);

                $this->item->customItemDetail->update([
                    'format_id'           => $format->id,
                    'paper_id'            => $paper->id,
                    'actual_quantity'     => $this->actualQuantity,
                    'print_quantity'      => $printQty,
                    'units_per_sheet'     => $format->units_per_sra3_sheet,
                    'designer_id'         => $this->designerId,
                    'paper_delivery_cost' => $paper->getRawOriginal('delivery_cost'),
                    'client_description'  => $this->clientDescription ?: null,
                ]);

                $this->item->customItemDetail->refresh();

                $this->item->customItemServices->each(function (CustomItemService $svc) use ($pricing): void {
                    $cost = $pricing->resolveModel($svc->pricing_model_snapshot)
                        ->calculate($svc, $this->item->customItemDetail);
                    $svc->update(['calculated_cost' => $cost]);
                });

                $price = $pricing->calculateCustomItem($this->item->customItemDetail->refresh());
                $this->item->update(['price_calculated' => $price]);
            }
        });

        app(OrderTotalService::class)->recalculate($this->order);
        $this->dispatch('item-saved');
    }

    public function render(): View
    {
        $formats   = Format::active()->orderBy('name')->get(['id', 'name', 'units_per_sra3_sheet']);
        $papers    = Paper::active()->orderBy('name')->get(['id', 'name', 'weight_gsm', 'price_per_sheet']);
        $designers = User::where('role', 'designer')->whereNull('deleted_at')->orderBy('name')->get(['id', 'name']);
        $services  = CustomService::active()->orderBy('name')->get(['id', 'name', 'pricing_model']);

        $attachedServices = $this->item?->customItemServices ?? collect();

        return view('livewire.orders.items.custom-item-form', [
            'formats'          => $formats,
            'papers'           => $papers,
            'designers'        => $designers,
            'availableServices' => $services,
            'attachedServices' => $attachedServices,
        ]);
    }

    private function attachServiceToItem(OrderItem $item, CustomItemDetail $detail, CustomService $svc, ?string $side, ?int $manualQty): void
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
