<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreProductRequest;
use App\Http\Requests\Admin\UpdateProductRequest;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ProductsController extends Controller
{
    public function index(): View
    {
        return view('admin.products.index');
    }

    public function store(StoreProductRequest $request): RedirectResponse
    {
        Product::create($request->validated());

        return back()->with('success', 'Product created.');
    }

    public function update(UpdateProductRequest $request, Product $product): RedirectResponse
    {
        $product->update($request->validated());

        return back()->with('success', "{$product->name} updated.");
    }

    public function archive(Product $product): RedirectResponse
    {
        $product->update(['archived_at' => now(), 'is_active' => false]);

        OrderItem::where('product_id', $product->id)->update(['is_archived_snapshot' => true]);

        return back()->with('success', "{$product->name} archived.");
    }

    public function restore(Product $product): RedirectResponse
    {
        $product->update(['archived_at' => null, 'is_active' => true]);

        return back()->with('success', "{$product->name} restored.");
    }
}
