<?php

declare(strict_types=1);

namespace App\Livewire\Admin\CustomServices;

use App\Models\CustomService;
use App\Models\Format;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\View\View;
use Livewire\Attributes\On;
use Livewire\Component;

class ServiceForm extends Component
{
    public ?int $modelId = null;

    public string $name = '';

    public string $pricingModel = 'per_size';

    public bool $isDefault = false;

    public bool $includeInDescription = false;

    /** @var array<string, array<int|string, mixed>> */
    public array $prices = [];

    #[On('open-custom-service-form')]
    public function openForm(?int $id = null): void
    {
        $this->reset(['name', 'modelId', 'prices']);
        $this->pricingModel         = 'per_size';
        $this->isDefault            = false;
        $this->includeInDescription = false;
        $this->modelId              = $id;

        $formats = Format::active()->orderBy('name')->get();

        if ($id) {
            $service                    = CustomService::with('prices')->findOrFail($id);
            $this->name                 = $service->name;
            $this->pricingModel         = $service->pricing_model;
            $this->isDefault            = $service->is_default;
            $this->includeInDescription = $service->include_in_description;
            $this->initPrices($formats, $service->prices);
        } else {
            $this->initPrices($formats, new Collection());
        }

        $this->modal('custom-service-form')->show();
    }

    /** Format-independent modes use a single price (no per-format breakdown). */
    private const FORMAT_INDEPENDENT = ['sra3_sheet', 'per_unit'];

    /** @param Collection<int, \App\Models\CustomServicePrice> $existingPrices */
    private function initPrices(Collection $formats, Collection $existingPrices): void
    {
        $this->prices = [];

        // per_size: one price per format
        $this->prices['per_size'] = [];
        foreach ($formats as $format) {
            $this->prices['per_size'][$format->id] = '';
        }

        // two_sided: one price per format per side
        $this->prices['two_sided'] = [];
        foreach ($formats as $format) {
            $this->prices['two_sided'][$format->id] = ['long' => '', 'short' => ''];
        }

        // sra3_sheet / per_unit: single price, format-independent
        foreach (self::FORMAT_INDEPENDENT as $mode) {
            $this->prices[$mode] = '';
        }

        foreach ($existingPrices as $price) {
            $mode = $price->pricing_model;
            $fid  = $price->format_id;

            if ($mode === 'two_sided') {
                if (isset($this->prices['two_sided'][$fid]) && $price->side) {
                    $this->prices['two_sided'][$fid][$price->side] = number_format($price->getRawOriginal('price') / 100, 2, '.', '');
                }
            } elseif (in_array($mode, self::FORMAT_INDEPENDENT)) {
                $this->prices[$mode] = number_format($price->getRawOriginal('price') / 100, 2, '.', '');
            } elseif (array_key_exists($mode, $this->prices) && is_array($this->prices[$mode]) && array_key_exists($fid, $this->prices[$mode])) {
                $this->prices[$mode][$fid] = number_format($price->getRawOriginal('price') / 100, 2, '.', '');
            }
        }
    }

    public function save(): void
    {
        $this->validate([
            'name'                 => 'required|string|max:255',
            'pricingModel'         => 'required|in:per_size,two_sided,sra3_sheet,per_unit',
            'isDefault'            => 'boolean',
            'includeInDescription' => 'boolean',
            'prices.per_size.*'    => 'nullable|numeric|min:0',
            'prices.sra3_sheet'    => 'nullable|numeric|min:0',
            'prices.per_unit'      => 'nullable|numeric|min:0',
            'prices.two_sided.*.*' => 'nullable|numeric|min:0',
        ]);

        $data = [
            'name'                   => $this->name,
            'pricing_model'          => $this->pricingModel,
            'is_default'             => $this->isDefault,
            'include_in_description' => $this->includeInDescription,
        ];

        if ($this->modelId) {
            $service = CustomService::findOrFail($this->modelId);
            $service->update($data);
        } else {
            $service = CustomService::create($data);
        }

        $this->syncPrices($service);

        $this->modal('custom-service-form')->close();
        $this->dispatch('custom-service-saved');
    }

    private function syncPrices(CustomService $service): void
    {
        $service->prices()->delete();

        // per_size: one row per format
        foreach ($this->prices['per_size'] ?? [] as $formatId => $amount) {
            $kopecks = (int) round((float) ($amount ?? 0) * 100);

            if ($kopecks > 0) {
                $service->prices()->create([
                    'pricing_model' => 'per_size',
                    'format_id'     => (int) $formatId,
                    'side'          => null,
                    'price'         => $kopecks,
                ]);
            }
        }

        // sra3_sheet / per_unit: single format-independent row
        foreach (self::FORMAT_INDEPENDENT as $mode) {
            $kopecks = (int) round((float) ($this->prices[$mode] ?? 0) * 100);

            if ($kopecks > 0) {
                $service->prices()->create([
                    'pricing_model' => $mode,
                    'format_id'     => null,
                    'side'          => null,
                    'price'         => $kopecks,
                ]);
            }
        }

        // two_sided: one row per format per side
        foreach ($this->prices['two_sided'] ?? [] as $formatId => $sides) {
            foreach (['long', 'short'] as $side) {
                $kopecks = (int) round((float) ($sides[$side] ?? 0) * 100);

                if ($kopecks > 0) {
                    $service->prices()->create([
                        'pricing_model' => 'two_sided',
                        'format_id'     => (int) $formatId,
                        'side'          => $side,
                        'price'         => $kopecks,
                    ]);
                }
            }
        }
    }

    public function render(): View
    {
        $formats = Format::active()->orderBy('name')->get();

        return view('livewire.admin.custom-services.service-form', compact('formats'));
    }
}
