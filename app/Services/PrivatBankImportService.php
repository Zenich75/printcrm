<?php

declare(strict_types=1);

namespace App\Services;

use App\Jobs\MatchBankTransactions;
use App\Models\BankTransaction;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PrivatBankImportService
{
    public function import(): void
    {
        $transactions = $this->fetchFromApi();

        foreach ($transactions as $tx) {
            BankTransaction::firstOrCreate(
                ['external_id' => (string) $tx['id']],
                [
                    'amount'           => (int) round((float) $tx['amount'] * 100),
                    'description'      => $tx['description'] ?? '',
                    'transaction_date' => Carbon::parse($tx['date'])->toDateString(),
                    'is_processed'     => false,
                ]
            );
        }

        MatchBankTransactions::dispatch();

        Log::info('PrivatBank import: ' . count($transactions) . ' transactions fetched.');
    }

    /** @return array<int, array<string, mixed>> */
    public function fetchFromApi(): array
    {
        $date = now()->subDay()->format('d.m.Y');

        $response = Http::withBasicAuth(
            config('services.privatbank.merchant_id'),
            config('services.privatbank.password')
        )->get('https://api.privatbank.ua/p24api/statement', [
            'acc'       => config('services.privatbank.account'),
            'startDate' => $date,
            'endDate'   => now()->format('d.m.Y'),
        ]);

        if (! $response->successful()) {
            throw new \RuntimeException("PrivatBank API error: {$response->status()}");
        }

        return $response->json('statemrns.transinf.statements.statement', []);
    }
}
