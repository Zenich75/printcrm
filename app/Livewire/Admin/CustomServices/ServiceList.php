<?php

declare(strict_types=1);

namespace App\Livewire\Admin\CustomServices;

use App\Models\CustomService;
use App\Models\CustomServicePrice;
use App\Models\Format;
use Illuminate\View\View;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;

class ServiceList extends Component
{
    use WithPagination;

    public string $search = '';

    public ?int $expandedServiceId = null;

    public int $newPriceFormatId = 0;

    public string $newPricePricingModel = 'per_size';

    public string $newPriceSide = '';

    public int $newPriceAmount = 0;

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function openForm(?int $id = null): void
    {
        $this->dispatch('open-custom-service-form', id: $id);
    }

    public function archive(int $id): void
    {
        CustomService::findOrFail($id)->update(['archived_at' => now(), 'is_active' => false]);
    }

    public function restore(int $id): void
    {
        CustomService::findOrFail($id)->update(['archived_at' => null, 'is_active' => true]);
    }

    public function expandPrices(int $id): void
    {
        $this->expandedServiceId = $this->expandedServiceId === $id ? null : $id;
        $this->reset(['newPriceFormatId', 'newPricePricingModel', 'newPriceSide', 'newPriceAmount']);
        $this->newPricePricingModel = 'per_size';
    }

    public function addPrice(int $serviceId): void
    {
        $this->validate([
            'newPriceFormatId'      => 'required|exists:formats,id',
            'newPricePricingModel'  => 'required|in:per_size,two_sided,sra3_sheet,per_unit',
            'newPriceSide'          => 'nullable|in:long,short',
            'newPriceAmount'        => 'required|integer|min:0',
        ]);

        CustomService::findOrFail($serviceId)->prices()->create([
            'pricing_model' => $this->newPricePricingModel,
            'format_id'     => $this->newPriceFormatId,
            'side'          => $this->newPriceSide ?: null,
            'price'         => $this->newPriceAmount,
        ]);

        $this->reset(['newPriceFormatId', 'newPriceSide', 'newPriceAmount']);
        $this->newPricePricingModel = 'per_size';
    }

    public function removePrice(int $priceId): void
    {
        CustomServicePrice::findOrFail($priceId)->delete();
    }

    #[On('custom-service-saved')]
    public function handleSaved(): void
    {
        //
    }

    public function render(): View
    {
        $services = CustomService::withoutGlobalScopes()
            ->when($this->search, fn ($q) => $q->where('name', 'like', "%{$this->search}%"))
            ->with('prices.format')
            ->orderByRaw('archived_at IS NOT NULL')
            ->orderBy('name')
            ->paginate(20);

        $formats = Format::active()->orderBy('name')->get();

        return view('livewire.admin.custom-services.service-list', compact('services', 'formats'));
    }
}
