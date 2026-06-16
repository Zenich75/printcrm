<?php

use App\Jobs\PollPrivatBankTransactions;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::job(new PollPrivatBankTransactions)
    ->everyFifteenMinutes()
    ->withoutOverlapping(14)
    ->onFailure(fn () => Log::critical('PrivatBank polling job failed permanently.'));
