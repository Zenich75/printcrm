<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Products;

use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\View\View;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;

class ProductList extends Component
{
    use WithPagination;

    public string $search = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function openForm(?int $id = null): void
    {
        $this->dispatch('open-product-form', id: $id);
    }

    public function archive(int $id): void
    {
        $product = Product::findOrFail($id);
        $product->update(['archived_at' => now(), 'is_active' => false]);
        OrderItem::where('product_id', $id)->update(['is_archived_snapshot' => true]);
    }

    public function restore(int $id): void
    {
        Product::findOrFail($id)->update(['archived_at' => null, 'is_active' => true]);
    }

    #[On('product-saved')]
    public function handleSaved(): void
    {
        //
    }

    public function render(): View
    {
        $products = Product::withoutGlobalScopes()
            ->when($this->search, fn ($q) => $q->where('name', 'like', "%{$this->search}%")
                ->orWhere('sku', 'like', "%{$this->search}%"))
            ->orderByRaw('archived_at IS NOT NULL')
            ->orderBy('name')
            ->paginate(20);

        return view('livewire.admin.products.product-list', compact('products'));
    }
}
