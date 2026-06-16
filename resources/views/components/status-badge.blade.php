@props(['status', 'type' => 'order'])

@php
    $orderMap = [
        'draft'   => ['label' => 'Draft',    'color' => 'zinc'],
        'new'     => ['label' => 'New',      'color' => 'blue'],
        'inwork'  => ['label' => 'In Work',  'color' => 'yellow'],
        'toprint' => ['label' => 'To Print', 'color' => 'orange'],
        'tosend'  => ['label' => 'To Send',  'color' => 'violet'],
        'sent'    => ['label' => 'Sent',     'color' => 'green'],
    ];

    $paymentMap = [
        'unpaid'   => ['label' => 'Unpaid',   'color' => 'red'],
        'partial'  => ['label' => 'Partial',  'color' => 'yellow'],
        'paid'     => ['label' => 'Paid',     'color' => 'green'],
        'overpaid' => ['label' => 'Overpaid', 'color' => 'blue'],
    ];

    $map   = $type === 'payment' ? $paymentMap : $orderMap;
    $label = $map[$status]['label'] ?? $status;
    $color = $map[$status]['color'] ?? 'zinc';
@endphp

<flux:badge :color="$color">{{ __($label) }}</flux:badge>
