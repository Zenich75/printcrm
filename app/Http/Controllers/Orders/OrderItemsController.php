<?php

declare(strict_types=1);

namespace App\Http\Controllers\Orders;

use App\Http\Controllers\Controller;
use App\Http\Requests\Orders\StoreOrderItemRequest;
use App\Http\Requests\Orders\UpdateOrderItemRequest;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\TemplateService;
use App\Services\OrderTotalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class OrderItemsController extends Controller
{
    public function store(StoreOrderItemRequest $request, Order $order, OrderTotalService $totals): RedirectResponse
    {
        $this->authorize('update', $order);

        $type = $request->type;

        $product         = $type === 'product' ? Product::findOrFail($request->product_id) : null;
        $templateService = $type === 'template_service' ? TemplateService::findOrFail($request->template_service_id) : null;

        [$name, $unitPrice] = match ($type) {
            'product' => [
                $product->name,
                $product->getRawOriginal('price') + ($product->getRawOriginal('fixed_markup') ?? 0),
            ],
            'template_service' => [
                $templateService->name,
                $templateService->getRawOriginal('price'),
            ],
        };

        $isArchived = match ($type) {
            'product'          => $product->archived_at !== null,
            'template_service' => $templateService->archived_at !== null,
        };

        $qty = $request->quantity ?? 1;

        $order->items()->create([
            'type'                 => $type,
            'product_id'           => $request->product_id,
            'template_service_id'  => $request->template_service_id,
            'name_snapshot'        => $name,
            'quantity'             => $qty,
            'price_calculated'     => $unitPrice * $qty,
            'is_archived_snapshot' => $isArchived,
            'sort_order'           => ($order->items()->max('sort_order') ?? 0) + 1,
        ]);

        $totals->recalculate($order);

        return back()->with('success', 'Item added.');
    }

    public function update(UpdateOrderItemRequest $request, Order $order, OrderItem $item, OrderTotalService $totals): RedirectResponse
    {
        $this->authorize('update', $item);

        $qty = $request->quantity ?? $item->quantity;
        $unitPrice = (int) ($item->getRawOriginal('price_calculated') / max(1, $item->quantity));

        $item->update([
            'quantity'         => $qty,
            'price_calculated' => $unitPrice * $qty,
            'price_override'   => $request->price_override,
        ]);

        $totals->recalculate($order);

        return back();
    }

    public function destroy(Order $order, OrderItem $item, OrderTotalService $totals): RedirectResponse
    {
        $this->authorize('delete', $item);

        $item->delete();
        $totals->recalculate($order);

        return back()->with('success', 'Item removed.');
    }

    public function reorder(Request $request, Order $order): RedirectResponse
    {
        $this->authorize('update', $order);

        $items = $request->validate([
            'items'              => ['required', 'array'],
            'items.*.id'         => ['required', 'integer'],
            'items.*.sort_order' => ['required', 'integer'],
        ])['items'];

        foreach ($items as $row) {
            OrderItem::where('id', $row['id'])
                ->where('order_id', $order->id)
                ->update(['sort_order' => $row['sort_order']]);
        }

        return back();
    }
}
