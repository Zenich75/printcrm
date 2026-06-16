<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Products;

use App\Models\Product;
use Illuminate\View\View;
use Livewire\Attributes\On;
use Livewire\Component;

class ProductForm extends Component
{
    public ?int $modelId = null;

    public string $name = '';

    public string $sku = '';

    public int $price = 0;

    public int $fixedMarkup = 0;

    #[On('open-product-form')]
    public function openForm(?int $id = null): void
    {
        $this->reset(['name', 'sku', 'price', 'fixedMarkup', 'modelId']);
        $this->modelId = $id;

        if ($id) {
            $product           = Product::findOrFail($id);
            $this->name        = $product->name;
            $this->sku         = $product->sku ?? '';
            $this->price       = $product->getRawOriginal('price');
            $this->fixedMarkup = $product->getRawOriginal('fixed_markup') ?? 0;
        }

        $this->modal('product-form')->show();
    }

    public function save(): void
    {
        $this->validate([
            'name'        => 'required|string|max:255',
            'sku'         => 'nullable|string|max:100|unique:products,sku' . ($this->modelId ? ",{$this->modelId}" : ''),
            'price'       => 'required|integer|min:0',
            'fixedMarkup' => 'integer|min:0',
        ]);

        $data = [
            'name'         => $this->name,
            'sku'          => $this->sku ?: null,
            'price'        => $this->price,
            'fixed_markup' => $this->fixedMarkup,
        ];

        if ($this->modelId) {
            Product::findOrFail($this->modelId)->update($data);
        } else {
            Product::create($data);
        }

        $this->modal('product-form')->close();
        $this->dispatch('product-saved');
    }

    public function render(): View
    {
        return view('livewire.admin.products.product-form');
    }
}
