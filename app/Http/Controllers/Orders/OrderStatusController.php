<?php

declare(strict_types=1);

namespace App\Http\Controllers\Orders;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\PayrollService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class OrderStatusController extends Controller
{
    private const ALLOWED_TRANSITIONS = [
        'draft' => ['new'],
        'new' => ['inwork'],
        'inwork' => ['toprint'],
        'toprint' => ['tosend'],
        'tosend' => ['sent'],
    ];

    public function update(Request $request, Order $order, PayrollService $payroll): RedirectResponse
    {
        $target = $request->validate(['status' => 'required|string'])['status'];

        $this->authorize('advanceStatus', [$order, $target]);

        if (! $this->isValidTransition($order->status, $target)) {
            return back()->withErrors(['status' => "Cannot transition from {$order->status} to {$target}."]);
        }

        if ($target === 'new' && $order->items()->count() === 0) {
            return back()->withErrors(['status' => 'Order must have at least one item.']);
        }

        if ($target === 'toprint') {
            $missingFiles = $order->items()
                ->where('type', 'custom')
                ->whereDoesntHave('designFiles')
                ->count();

            if ($missingFiles > 0) {
                session()->flash('warning', "{$missingFiles} item(s) have no design files.");
            }
        }

        $order->update(['status' => $target]);

        if ($target === 'sent') {
            $payroll->recordForOrder($order);
        }

        return back()->with('success', "Status updated to {$target}.");
    }

    private function isValidTransition(string $from, string $to): bool
    {
        if ($to === 'draft') {
            return true;
        }

        return in_array($to, self::ALLOWED_TRANSITIONS[$from] ?? [], true);
    }
}
