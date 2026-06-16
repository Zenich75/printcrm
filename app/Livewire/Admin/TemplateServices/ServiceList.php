<?php

declare(strict_types=1);

namespace App\Livewire\Admin\TemplateServices;

use App\Models\OrderItem;
use App\Models\TemplateService;
use Illuminate\View\View;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;

class ServiceList extends Component
{
    use WithPagination;

    public string $search = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function openForm(?int $id = null): void
    {
        $this->dispatch('open-template-service-form', id: $id);
    }

    public function archive(int $id): void
    {
        TemplateService::findOrFail($id)->update(['archived_at' => now(), 'is_active' => false]);
        OrderItem::where('template_service_id', $id)->update(['is_archived_snapshot' => true]);
    }

    public function restore(int $id): void
    {
        TemplateService::findOrFail($id)->update(['archived_at' => null, 'is_active' => true]);
    }

    #[On('template-service-saved')]
    public function handleSaved(): void
    {
        //
    }

    public function render(): View
    {
        $services = TemplateService::withoutGlobalScopes()
            ->when($this->search, fn ($q) => $q->where('name', 'like', "%{$this->search}%"))
            ->orderByRaw('archived_at IS NOT NULL')
            ->orderBy('name')
            ->paginate(20);

        return view('livewire.admin.template-services.service-list', compact('services'));
    }
}
