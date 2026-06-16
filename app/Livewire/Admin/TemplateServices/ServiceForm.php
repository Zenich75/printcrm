<?php

declare(strict_types=1);

namespace App\Livewire\Admin\TemplateServices;

use App\Models\TemplateService;
use Illuminate\View\View;
use Livewire\Attributes\On;
use Livewire\Component;

class ServiceForm extends Component
{
    public ?int $modelId = null;

    public string $name = '';

    public int $price = 0;

    #[On('open-template-service-form')]
    public function openForm(?int $id = null): void
    {
        $this->reset(['name', 'price', 'modelId']);
        $this->modelId = $id;

        if ($id) {
            $service     = TemplateService::findOrFail($id);
            $this->name  = $service->name;
            $this->price = $service->getRawOriginal('price');
        }

        $this->modal('template-service-form')->show();
    }

    public function save(): void
    {
        $this->validate([
            'name'  => 'required|string|max:255',
            'price' => 'required|integer|min:0',
        ]);

        $data = ['name' => $this->name, 'price' => $this->price];

        if ($this->modelId) {
            TemplateService::findOrFail($this->modelId)->update($data);
        } else {
            TemplateService::create($data);
        }

        $this->modal('template-service-form')->close();
        $this->dispatch('template-service-saved');
    }

    public function render(): View
    {
        return view('livewire.admin.template-services.service-form');
    }
}
