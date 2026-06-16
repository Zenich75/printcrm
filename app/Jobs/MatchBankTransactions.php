<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Services\PaymentMatchingService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class MatchBankTransactions implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 60;

    public function __construct()
    {
        $this->onQueue('bank');
    }

    public function handle(PaymentMatchingService $service): void
    {
        $service->match();
    }
}
