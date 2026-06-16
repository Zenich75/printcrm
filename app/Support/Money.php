<?php

declare(strict_types=1);

namespace App\Support;

class Money
{
    public static function toKopecks(float|string|int $amount): int
    {
        return (int) round((float) $amount * 100);
    }

    public static function format(int $kopecks): string
    {
        return number_format($kopecks / 100, 2, '.', ' ');
    }
}
