<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Services\PrivatBankImportService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class PollPrivatBankTransactions implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 60;

    public function __construct()
    {
        $this->onQueue('bank');
    }

    public function handle(PrivatBankImportService $service): void
    {
        $service->import();
    }
}
