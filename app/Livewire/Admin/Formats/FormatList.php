<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Formats;

use App\Models\Format;
use Illuminate\View\View;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;

class FormatList extends Component
{
    use WithPagination;

    public string $search = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function openForm(?int $id = null): void
    {
        $this->dispatch('open-format-form', id: $id);
    }

    public function archive(int $id): void
    {
        Format::findOrFail($id)->update(['archived_at' => now(), 'is_active' => false]);
    }

    public function restore(int $id): void
    {
        Format::findOrFail($id)->update(['archived_at' => null, 'is_active' => true]);
    }

    #[On('format-saved')]
    public function handleSaved(): void
    {
        //
    }

    public function render(): View
    {
        $formats = Format::withoutGlobalScopes()
            ->when($this->search, fn ($q) => $q->where('name', 'like', "%{$this->search}%"))
            ->orderByRaw('archived_at IS NOT NULL')
            ->orderBy('name')
            ->paginate(20);

        return view('livewire.admin.formats.format-list', compact('formats'));
    }
}
