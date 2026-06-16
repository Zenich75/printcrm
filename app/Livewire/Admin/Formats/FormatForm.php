<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Formats;

use App\Models\Format;
use Illuminate\View\View;
use Livewire\Attributes\On;
use Livewire\Component;

class FormatForm extends Component
{
    public ?int $modelId = null;

    public string $name = '';

    public int $widthMm = 0;

    public int $heightMm = 0;

    public int $unitsPerSra3Sheet = 1;

    #[On('open-format-form')]
    public function openForm(?int $id = null): void
    {
        $this->reset(['name', 'widthMm', 'heightMm', 'modelId']);
        $this->unitsPerSra3Sheet = 1;
        $this->modelId           = $id;

        if ($id) {
            $format                  = Format::findOrFail($id);
            $this->name              = $format->name;
            $this->widthMm           = $format->width_mm;
            $this->heightMm          = $format->height_mm;
            $this->unitsPerSra3Sheet = $format->units_per_sra3_sheet;
        }

        $this->modal('format-form')->show();
    }

    public function save(): void
    {
        $this->validate([
            'name'              => 'required|string|max:100',
            'widthMm'           => 'required|integer|min:1',
            'heightMm'          => 'required|integer|min:1',
            'unitsPerSra3Sheet' => 'required|integer|min:1',
        ]);

        $data = [
            'name'                 => $this->name,
            'width_mm'             => $this->widthMm,
            'height_mm'            => $this->heightMm,
            'units_per_sra3_sheet' => $this->unitsPerSra3Sheet,
        ];

        if ($this->modelId) {
            Format::findOrFail($this->modelId)->update($data);
        } else {
            Format::create($data);
        }

        $this->modal('format-form')->close();
        $this->dispatch('format-saved');
    }

    public function render(): View
    {
        return view('livewire.admin.formats.format-form');
    }
}
