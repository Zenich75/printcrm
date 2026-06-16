<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Papers;

use App\Models\Paper;
use Illuminate\View\View;
use Livewire\Attributes\On;
use Livewire\Component;

class PaperForm extends Component
{
    public ?int $modelId = null;

    public string $name = '';

    public string $weightGsm = '';

    public int $pricePerSheet = 0;

    public int $deliveryCost = 0;

    #[On('open-paper-form')]
    public function openForm(?int $id = null): void
    {
        $this->reset(['name', 'weightGsm', 'pricePerSheet', 'deliveryCost', 'modelId']);
        $this->modelId = $id;

        if ($id) {
            $paper               = Paper::findOrFail($id);
            $this->name          = $paper->name;
            $this->weightGsm     = $paper->weight_gsm ?? '';
            $this->pricePerSheet = $paper->getRawOriginal('price_per_sheet');
            $this->deliveryCost  = $paper->getRawOriginal('delivery_cost');
        }

        $this->modal('paper-form')->show();
    }

    public function save(): void
    {
        $this->validate([
            'name'          => 'required|string|max:255',
            'weightGsm'     => 'nullable|string|max:20',
            'pricePerSheet' => 'required|integer|min:0',
            'deliveryCost'  => 'required|integer|min:0',
        ]);

        $data = [
            'name'            => $this->name,
            'weight_gsm'      => $this->weightGsm ?: null,
            'price_per_sheet' => $this->pricePerSheet,
            'delivery_cost'   => $this->deliveryCost,
        ];

        if ($this->modelId) {
            Paper::findOrFail($this->modelId)->update($data);
        } else {
            Paper::create($data);
        }

        $this->modal('paper-form')->close();
        $this->dispatch('paper-saved');
    }

    public function render(): View
    {
        return view('livewire.admin.papers.paper-form');
    }
}
