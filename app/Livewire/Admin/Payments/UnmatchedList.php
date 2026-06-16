<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Payments;

use App\Models\BankTransaction;
use App\Models\Order;
use App\Models\Payment;
use App\Services\OrderTotalService;
use Illuminate\View\View;
use Livewire\Component;
use Livewire\WithPagination;

class UnmatchedList extends Component
{
    use WithPagination;

    public string $orderSearch = '';

    public function matchTransaction(int $txId, int $orderId): void
    {
        $this->authorize('create', Payment::class);

        $tx    = BankTransaction::findOrFail($txId);
        $order = Order::findOrFail($orderId);

        Payment::create([
            'order_id'            => $order->id,
            'bank_transaction_id' => $tx->id,
            'amount'              => $tx->getRawOriginal('amount'),
            'payer_description'   => $tx->description,
            'transaction_date'    => $tx->transaction_date,
            'is_matched_manually' => true,
            'created_by'          => auth()->id(),
        ]);

        $tx->update(['is_processed' => true]);

        app(OrderTotalService::class)->updatePaymentStatus($order);

        $this->resetPage();
    }

    public function ignoreTransaction(int $txId): void
    {
        $this->authorize('create', Payment::class);

        BankTransaction::findOrFail($txId)->update(['is_processed' => true]);

        $this->resetPage();
    }

    public function render(): View
    {
        $transactions = BankTransaction::where('is_processed', false)
            ->orderBy('transaction_date', 'desc')
            ->paginate(25);

        $orders = Order::when(
            $this->orderSearch,
            fn ($q) => $q->where('number', 'like', "%{$this->orderSearch}%")
        )->orderBy('number')->limit(20)->get();

        return view('livewire.admin.payments.unmatched-list', [
            'transactions' => $transactions,
            'orders'       => $orders,
        ]);
    }
}
