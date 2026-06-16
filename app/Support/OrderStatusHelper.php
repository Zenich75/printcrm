<?php

declare(strict_types=1);

namespace App\Support;

class OrderStatusHelper
{
    private const ORDER_MAP = [
        'draft'   => ['label' => 'Draft',    'color' => 'zinc'],
        'new'     => ['label' => 'New',      'color' => 'blue'],
        'inwork'  => ['label' => 'In Work',  'color' => 'yellow'],
        'toprint' => ['label' => 'To Print', 'color' => 'orange'],
        'tosend'  => ['label' => 'To Send',  'color' => 'violet'],
        'sent'    => ['label' => 'Sent',     'color' => 'green'],
    ];

    private const PAYMENT_MAP = [
        'unpaid'   => ['label' => 'Unpaid',   'color' => 'red'],
        'partial'  => ['label' => 'Partial',  'color' => 'yellow'],
        'paid'     => ['label' => 'Paid',     'color' => 'green'],
        'overpaid' => ['label' => 'Overpaid', 'color' => 'blue'],
    ];

    private const NEXT_STATUS = [
        'draft'   => 'new',
        'new'     => 'inwork',
        'inwork'  => 'toprint',
        'toprint' => 'tosend',
        'tosend'  => 'sent',
    ];

    public static function label(string $status): string
    {
        return __(self::ORDER_MAP[$status]['label'] ?? $status);
    }

    public static function color(string $status): string
    {
        return self::ORDER_MAP[$status]['color'] ?? 'zinc';
    }

    public static function paymentLabel(string $status): string
    {
        return __(self::PAYMENT_MAP[$status]['label'] ?? $status);
    }

    public static function paymentColor(string $status): string
    {
        return self::PAYMENT_MAP[$status]['color'] ?? 'zinc';
    }

    public static function nextStatus(string $current): ?string
    {
        return self::NEXT_STATUS[$current] ?? null;
    }
}
