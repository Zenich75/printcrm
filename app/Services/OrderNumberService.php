<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Facades\DB;

class OrderNumberService
{
    public function generate(): string
    {
        return DB::transaction(function (): string {
            $year = now()->year;
            $max = Order::withTrashed()
                ->whereYear('created_at', $year)
                ->lockForUpdate()
                ->max(DB::raw("CAST(SUBSTRING_INDEX(number, '-', -1) AS UNSIGNED)"));

            $next = ($max ?? 0) + 1;

            return sprintf('ORD-%d-%04d', $year, $next);
        });
    }
}
