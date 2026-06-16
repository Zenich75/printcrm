@php
    $deliveryLabels = [
        'pickup'      => __('Pickup'),
        'nova_poshta' => __('Nova Poshta'),
        'courier'     => __('Courier'),
    ];
@endphp

<div class="space-y-6">
    {{-- Filter bar --}}
    <div class="flex flex-wrap gap-3 items-end">
        <flux:field class="w-48">
            <flux:label>{{ __('Delivery type') }}</flux:label>
            <flux:select wire:model.live="deliveryTypeFilter">
                <flux:select.option value="">{{ __('All') }}</flux:select.option>
                <flux:select.option value="pickup">{{ __('Pickup') }}</flux:select.option>
                <flux:select.option value="nova_poshta">{{ __('Nova Poshta') }}</flux:select.option>
                <flux:select.option value="courier">{{ __('Courier') }}</flux:select.option>
            </flux:select>
        </flux:field>

        <flux:field class="w-44">
            <flux:label>{{ __('Deadline to') }}</flux:label>
            <flux:input type="date" wire:model.live="deadlineTo" />
        </flux:field>
    </div>

    {{-- Ready to Print --}}
    <div>
        <flux:heading size="lg" class="mb-3">{{ __('Ready to Print') }}</flux:heading>

        @if ($toprint->isEmpty())
            <flux:callout variant="success" icon="check-circle">
                <flux:callout.text>{{ __('No orders waiting to print.') }}</flux:callout.text>
            </flux:callout>
        @else
            <flux:table>
                <flux:table.columns>
                    <flux:table.column>{{ __('Order') }}</flux:table.column>
                    <flux:table.column>{{ __('Client') }}</flux:table.column>
                    <flux:table.column>{{ __('Items') }}</flux:table.column>
                    <flux:table.column>{{ __('Deadline') }}</flux:table.column>
                    <flux:table.column>{{ __('Delivery') }}</flux:table.column>
                    <flux:table.column>{{ __('TTN') }}</flux:table.column>
                    <flux:table.column></flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @foreach ($toprint as $order)
                        <flux:table.row :key="$order->id">
                            <flux:table.cell>
                                <a href="{{ route('orders.show', $order) }}" class="font-medium hover:underline">
                                    {{ $order->number }}
                                </a>
                            </flux:table.cell>
                            <flux:table.cell class="text-sm">{{ $order->client?->name ?? '—' }}</flux:table.cell>
                            <flux:table.cell>{{ $order->items->count() }}</flux:table.cell>
                            <flux:table.cell>
                                @if ($order->deadline)
                                    <span class="{{ $order->deadline->isPast() ? 'text-red-600 font-semibold' : '' }}">
                                        {{ $order->deadline->format('d.m.Y') }}
                                    </span>
                                @else
                                    <span class="text-zinc-400">—</span>
                                @endif
                            </flux:table.cell>
                            <flux:table.cell>
                                @if ($order->delivery_type)
                                    <flux:badge color="blue" size="sm">{{ $deliveryLabels[$order->delivery_type] ?? $order->delivery_type }}</flux:badge>
                                @else
                                    <span class="text-zinc-400">—</span>
                                @endif
                            </flux:table.cell>
                            <flux:table.cell>
                                <flux:input
                                    size="sm"
                                    value="{{ $order->ttn }}"
                                    :placeholder="__('Enter TTN…')"
                                    x-on:blur="$wire.updateTtn({{ $order->id }}, $event.target.value)"
                                    class="w-36"
                                />
                            </flux:table.cell>
                            <flux:table.cell align="end">
                                <flux:button
                                    size="sm"
                                    variant="primary"
                                    wire:click="markSent({{ $order->id }})"
                                    x-on:click.prevent="if (!confirm('{{ addslashes(__('Mark order :number as sent?', ['number' => $order->number])) }}')) $event.stopImmediatePropagation()"
                                >{{ __('Mark Sent') }}</flux:button>
                            </flux:table.cell>
                        </flux:table.row>
                    @endforeach
                </flux:table.rows>
            </flux:table>
        @endif
    </div>

    {{-- Ready to Send --}}
    <div>
        <flux:heading size="lg" class="mb-3">{{ __('Ready to Send') }}</flux:heading>

        @if ($tosend->isEmpty())
            <flux:callout variant="success" icon="check-circle">
                <flux:callout.text>{{ __('No orders waiting to send.') }}</flux:callout.text>
            </flux:callout>
        @else
            <flux:table>
                <flux:table.columns>
                    <flux:table.column>{{ __('Order') }}</flux:table.column>
                    <flux:table.column>{{ __('Client') }}</flux:table.column>
                    <flux:table.column>{{ __('Items') }}</flux:table.column>
                    <flux:table.column>{{ __('Deadline') }}</flux:table.column>
                    <flux:table.column>{{ __('Delivery') }}</flux:table.column>
                    <flux:table.column>{{ __('TTN') }}</flux:table.column>
                    <flux:table.column></flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @foreach ($tosend as $order)
                        <flux:table.row :key="$order->id">
                            <flux:table.cell>
                                <a href="{{ route('orders.show', $order) }}" class="font-medium hover:underline">
                                    {{ $order->number }}
                                </a>
                            </flux:table.cell>
                            <flux:table.cell class="text-sm">{{ $order->client?->name ?? '—' }}</flux:table.cell>
                            <flux:table.cell>{{ $order->items->count() }}</flux:table.cell>
                            <flux:table.cell>
                                @if ($order->deadline)
                                    <span class="{{ $order->deadline->isPast() ? 'text-red-600 font-semibold' : '' }}">
                                        {{ $order->deadline->format('d.m.Y') }}
                                    </span>
                                @else
                                    <span class="text-zinc-400">—</span>
                                @endif
                            </flux:table.cell>
                            <flux:table.cell>
                                @if ($order->delivery_type)
                                    <flux:badge color="blue" size="sm">{{ $deliveryLabels[$order->delivery_type] ?? $order->delivery_type }}</flux:badge>
                                @else
                                    <span class="text-zinc-400">—</span>
                                @endif
                            </flux:table.cell>
                            <flux:table.cell>
                                <flux:input
                                    size="sm"
                                    value="{{ $order->ttn }}"
                                    :placeholder="__('Enter TTN…')"
                                    x-on:blur="$wire.updateTtn({{ $order->id }}, $event.target.value)"
                                    class="w-36"
                                />
                            </flux:table.cell>
                            <flux:table.cell align="end">
                                <flux:button
                                    size="sm"
                                    variant="primary"
                                    wire:click="markSent({{ $order->id }})"
                                    x-on:click.prevent="if (!confirm('{{ addslashes(__('Mark order :number as sent?', ['number' => $order->number])) }}')) $event.stopImmediatePropagation()"
                                >{{ __('Mark Sent') }}</flux:button>
                            </flux:table.cell>
                        </flux:table.row>
                    @endforeach
                </flux:table.rows>
            </flux:table>
        @endif
    </div>
</div>
