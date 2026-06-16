<?php

declare(strict_types=1);

namespace App\Livewire\Payments;

use App\Models\Order;
use App\Models\Payment;
use App\Services\OrderTotalService;
use Illuminate\View\View;
use Livewire\Attributes\On;
use Livewire\Component;

class PaymentList extends Component
{
    public Order $order;

    public bool $isAdmin = false;

    public ?int $newAmount = null;

    public ?string $newDate = null;

    public string $newDescription = '';

    public function mount(Order $order): void
    {
        $this->order   = $order;
        $this->isAdmin = auth()->user()?->role === 'admin';
    }

    public function addPayment(): void
    {
        $this->authorize('create', Payment::class);

        $this->validate([
            'newAmount'      => ['required', 'integer', 'min:1'],
            'newDate'        => ['required', 'date'],
            'newDescription' => ['nullable', 'string', 'max:500'],
        ]);

        Payment::create([
            'order_id'            => $this->order->id,
            'bank_transaction_id' => null,
            'amount'              => $this->newAmount,
            'payer_description'   => $this->newDescription ?: null,
            'transaction_date'    => $this->newDate,
            'is_matched_manually' => true,
            'created_by'          => auth()->id(),
        ]);

        app(OrderTotalService::class)->updatePaymentStatus($this->order);

        $this->reset(['newAmount', 'newDate', 'newDescription']);
        $this->dispatch('payment-added');
    }

    public function deletePayment(int $id): void
    {
        $payment = Payment::findOrFail($id);
        $this->authorize('delete', $payment);

        $payment->delete();
        app(OrderTotalService::class)->updatePaymentStatus($this->order);

        $this->dispatch('payment-deleted');
    }

    #[On('payment-added')]
    #[On('payment-deleted')]
    public function render(): View
    {
        $payments = $this->order->payments()->with('bankTransaction')->get();
        $paid     = (int) $payments->sum(fn ($p) => $p->getRawOriginal('amount'));
        $total    = (int) ($this->order->getRawOriginal('total_override')
            ?? $this->order->getRawOriginal('total_calculated'));

        return view('livewire.payments.payment-list', [
            'payments' => $payments,
            'paid'     => $paid,
            'total'    => $total,
        ]);
    }
}
