<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\MatchPaymentRequest;
use App\Http\Requests\StorePaymentRequest;
use App\Models\BankTransaction;
use App\Models\Order;
use App\Models\Payment;
use App\Services\OrderTotalService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class PaymentsController extends Controller
{
    public function store(StorePaymentRequest $request): RedirectResponse
    {
        $order = Order::findOrFail($request->order_id);

        Payment::create([
            'order_id'            => $order->id,
            'bank_transaction_id' => null,
            'amount'              => $request->amount,
            'payer_description'   => $request->payer_description,
            'transaction_date'    => $request->transaction_date,
            'is_matched_manually' => true,
            'created_by'          => Auth::id(),
        ]);

        app(OrderTotalService::class)->updatePaymentStatus($order);

        return back()->with('success', 'Payment recorded.');
    }

    public function match(MatchPaymentRequest $request): RedirectResponse
    {
        $tx    = BankTransaction::findOrFail($request->bank_transaction_id);
        $order = Order::findOrFail($request->order_id);

        Payment::create([
            'order_id'            => $order->id,
            'bank_transaction_id' => $tx->id,
            'amount'              => $tx->getRawOriginal('amount'),
            'payer_description'   => $tx->description,
            'transaction_date'    => $tx->transaction_date,
            'is_matched_manually' => true,
            'created_by'          => Auth::id(),
        ]);

        $tx->update(['is_processed' => true]);

        app(OrderTotalService::class)->updatePaymentStatus($order);

        return back()->with('success', 'Transaction matched.');
    }

    public function destroy(Payment $payment): RedirectResponse
    {
        $order = $payment->order;
        $payment->delete();
        app(OrderTotalService::class)->updatePaymentStatus($order);

        return back()->with('success', 'Payment removed.');
    }

    public function unmatchedTransactions(): View
    {
        return view('livewire.admin.payments.unmatched');
    }
}
