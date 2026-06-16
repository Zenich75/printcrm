<?php

declare(strict_types=1);

namespace App\Http\Controllers\Orders;

use App\Http\Controllers\Controller;
use App\Http\Requests\Orders\StoreOrderRequest;
use App\Http\Requests\Orders\UpdateOrderRequest;
use App\Models\Order;
use App\Services\OrderNumberService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class OrdersController extends Controller
{
    public function index(): View
    {
        return view('livewire.orders.order-list');
    }

    public function create(): View
    {
        $this->authorize('create', Order::class);

        return view('livewire.orders.order-create');
    }

    public function store(StoreOrderRequest $request, OrderNumberService $numbers): RedirectResponse
    {
        $order = Order::create([
            ...$request->validated(),
            'number' => $numbers->generate(),
            'manager_id' => $request->validated('manager_id') ?? Auth::id(),
            'status' => 'draft',
        ]);

        return redirect()->route('orders.edit', $order)
            ->with('success', "Order {$order->number} created.");
    }

    public function show(Order $order): View
    {
        $this->authorize('view', $order);

        return view('livewire.orders.order-show', compact('order'));
    }

    public function edit(Order $order): View
    {
        $this->authorize('update', $order);

        return view('livewire.orders.order-edit', compact('order'));
    }

    public function update(UpdateOrderRequest $request, Order $order): RedirectResponse
    {
        $this->authorize('update', $order);
        $order->update($request->validated());

        return back()->with('success', 'Order updated.');
    }

    public function destroy(Order $order): RedirectResponse
    {
        $this->authorize('delete', $order);
        $order->delete();

        return redirect()->route('orders.index')
            ->with('success', 'Order deleted.');
    }
}
