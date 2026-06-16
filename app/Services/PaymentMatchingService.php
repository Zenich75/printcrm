<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\BankTransaction;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Support\Facades\Log;

class PaymentMatchingService
{
    public function __construct(private readonly OrderTotalService $orderTotalService) {}

    public function match(): void
    {
        BankTransaction::where('is_processed', false)
            ->orderBy('transaction_date')
            ->each(function (BankTransaction $tx): void {
                $order = $this->findOrderByDescription($tx->description ?? '');

                if ($order) {
                    Payment::create([
                        'order_id'            => $order->id,
                        'bank_transaction_id' => $tx->id,
                        'amount'              => $tx->getRawOriginal('amount'),
                        'payer_description'   => $tx->description,
                        'transaction_date'    => $tx->transaction_date,
                        'is_matched_manually' => false,
                    ]);

                    $this->orderTotalService->updatePaymentStatus($order);

                    Log::info("Matched transaction {$tx->external_id} to order {$order->number}");
                }

                $tx->update(['is_processed' => true]);
            });
    }

    public function findOrderByDescription(string $description): ?Order
    {
        preg_match('/ORD[-\s]?\d{4}[-\s]?\d{1,6}/iu', $description, $matches);

        if (empty($matches)) {
            return null;
        }

        $number = strtoupper(preg_replace('/\s+/', '-', trim($matches[0])));

        return Order::where('number', $number)->first();
    }
}
