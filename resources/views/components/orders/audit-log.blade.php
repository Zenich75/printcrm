@props(['logs', 'isAdmin' => false])

@php
    $moneyFields  = ['total_calculated', 'total_override', 'price_calculated', 'price_override', 'amount', 'calculated_cost'];
    $statusFields = ['status', 'payment_status'];

    $fieldLabels = [
        'status'           => __('Status'),
        'payment_status'   => __('Payment Status'),
        'total_calculated' => __('Calculated Total'),
        'total_override'   => __('Total Override'),
        'price_calculated' => __('Calculated Price'),
        'price_override'   => __('Price Override'),
        'amount'           => __('Amount'),
        'calculated_cost'  => __('Calculated Cost'),
        'ttn'              => __('TTN'),
        'delivery_type'    => __('Delivery Type'),
        'delivery_address' => __('Delivery Address'),
        'client_name'      => __('Client Name'),
        'client_phone'     => __('Client Phone'),
        'notes'            => __('Notes'),
        'deadline'         => __('Deadline'),
    ];
@endphp

@if ($isAdmin)
    <div x-data="{ open: false }" class="mt-6">
        <button
            type="button"
            x-on:click="open = !open"
            class="flex items-center gap-1.5 text-sm text-zinc-500 hover:text-zinc-700 dark:hover:text-zinc-300"
        >
            <flux:icon.clock class="size-4 shrink-0" />
            <span x-show="!open">{{ __('Show history (:count changes)', ['count' => count($logs)]) }}</span>
            <span x-show="open" x-cloak>{{ __('Hide history') }}</span>
        </button>

        <div x-show="open" x-cloak x-transition class="mt-4 space-y-3">
            @forelse ($logs as $log)
                @php
                    $label    = $fieldLabels[$log->field_changed] ?? str_replace('_', ' ', ucfirst($log->field_changed));
                    $isMoney  = in_array($log->field_changed, $moneyFields);
                    $isStatus = in_array($log->field_changed, $statusFields);
                @endphp
                <div class="flex items-start gap-3 text-sm">
                    @if ($isMoney)
                        <flux:icon.banknotes class="mt-0.5 size-4 shrink-0 text-zinc-400" />
                    @elseif ($isStatus)
                        <flux:icon.tag class="mt-0.5 size-4 shrink-0 text-zinc-400" />
                    @else
                        <flux:icon.pencil-square class="mt-0.5 size-4 shrink-0 text-zinc-400" />
                    @endif

                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5">
                            <span class="shrink-0 text-zinc-500">
                                {{ $log->created_at?->format('d.m.Y H:i') }}
                            </span>
                            <span class="font-medium text-zinc-700 dark:text-zinc-300">
                                {{ $log->user?->name ?? __('System') }}
                            </span>
                            <span class="text-zinc-500">{{ __('changed') }}</span>
                            <span class="font-medium text-zinc-700 dark:text-zinc-300">{{ $label }}</span>
                        </div>

                        <div class="mt-1 flex flex-wrap items-center gap-2">
                            @if ($isMoney)
                                <span class="text-zinc-500">
                                    {{ $log->old_value !== '' ? number_format((int) $log->old_value / 100, 2, '.', ' ') . ' ₴' : '—' }}
                                </span>
                                <flux:icon.arrow-right class="size-3 shrink-0 text-zinc-400" />
                                <span class="text-zinc-800 dark:text-zinc-200">
                                    {{ $log->new_value !== '' ? number_format((int) $log->new_value / 100, 2, '.', ' ') . ' ₴' : '—' }}
                                </span>
                            @elseif ($isStatus)
                                <flux:badge size="sm" color="zinc">{{ $log->old_value ?: '—' }}</flux:badge>
                                <flux:icon.arrow-right class="size-3 shrink-0 text-zinc-400" />
                                <flux:badge size="sm" color="blue">{{ $log->new_value ?: '—' }}</flux:badge>
                            @else
                                <span class="text-zinc-500">{{ $log->old_value ?: '—' }}</span>
                                <flux:icon.arrow-right class="size-3 shrink-0 text-zinc-400" />
                                <span class="text-zinc-800 dark:text-zinc-200">{{ $log->new_value ?: '—' }}</span>
                            @endif
                        </div>
                    </div>
                </div>
            @empty
                <p class="text-sm text-zinc-500">{{ __('No changes recorded yet.') }}</p>
            @endforelse
        </div>
    </div>
@endif
