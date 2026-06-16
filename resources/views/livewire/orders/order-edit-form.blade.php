@php use App\Support\OrderStatusHelper; @endphp

<div class="space-y-6">
    {{-- Header card: order meta + status controls --}}
    <flux:card>
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div class="space-y-1">
                <div class="flex items-center gap-3">
                    <flux:heading size="lg">{{ $order->number }}</flux:heading>
                    <x-status-badge :status="$order->status" />
                    <x-status-badge :status="$order->payment_status" type="payment" />
                </div>

                <div class="text-sm text-zinc-500 space-x-4">
                    <span>{{ __('Manager:') }} <strong class="text-zinc-700 dark:text-zinc-200">{{ $order->manager?->name ?? '—' }}</strong></span>
                    <span>{{ __('Client:') }} <strong class="text-zinc-700 dark:text-zinc-200">{{ $order->client?->name ?? '—' }}</strong></span>
                    @if ($order->deadline)
                        <span>{{ __('Deadline:') }}
                            <strong @class([
                                'text-red-600 dark:text-red-400' => $order->deadline->isPast() && $order->status !== 'sent',
                                'text-zinc-700 dark:text-zinc-200' => !($order->deadline->isPast() && $order->status !== 'sent'),
                            ])>{{ $order->deadline->format('d.m.Y') }}</strong>
                        </span>
                    @endif
                </div>
            </div>

            {{-- Status controls --}}
            <div class="flex items-center gap-2 shrink-0">
                @if ($nextStatus)
                    <flux:button
                        variant="primary"
                        icon="arrow-right"
                        wire:click="advanceStatus('{{ $nextStatus }}')"
                        wire:confirm="{{ __('Move to :status?', ['status' => OrderStatusHelper::label($nextStatus)]) }}"
                    >
                        {{ OrderStatusHelper::label($nextStatus) }}
                    </flux:button>
                @endif

                @if ($isAdmin && $order->status !== 'draft')
                    <flux:dropdown>
                        <flux:button icon="chevron-down" variant="ghost" />
                        <flux:menu>
                            @foreach (['draft','new','inwork','toprint','tosend','sent'] as $s)
                                @if ($s !== $order->status)
                                    <flux:menu.item wire:click="advanceStatus('{{ $s }}')">
                                        {{ __('Set :status', ['status' => OrderStatusHelper::label($s)]) }}
                                    </flux:menu.item>
                                @endif
                            @endforeach
                        </flux:menu>
                    </flux:dropdown>
                @endif

                @if ($isAdmin)
                    <flux:button
                        variant="danger"
                        icon="trash"
                        wire:click="deleteOrder"
                        wire:confirm="{{ __('Delete this order permanently?') }}"
                    />
                @endif
            </div>
        </div>

        {{-- Editable fields row --}}
        <div class="mt-4 grid grid-cols-1 md:grid-cols-3 gap-4 border-t pt-4">
            @if ($isAdmin)
                <flux:field>
                    <flux:label>{{ __('Manager') }}</flux:label>
                    <flux:select wire:model.live="order.manager_id">
                        @foreach ($managers as $manager)
                            <flux:select.option :value="$manager->id">{{ $manager->name }}</flux:select.option>
                        @endforeach
                    </flux:select>
                </flux:field>
            @endif

            <flux:field>
                <flux:label>{{ __('Deadline') }}</flux:label>
                <flux:input type="date" wire:model.live="order.deadline" />
            </flux:field>

            <flux:field>
                <flux:label>{{ __('Delivery') }}</flux:label>
                <flux:select wire:model.live="order.delivery_type">
                    <flux:select.option value="">{{ __('— None —') }}</flux:select.option>
                    <flux:select.option value="pickup">{{ __('Pickup') }}</flux:select.option>
                    <flux:select.option value="nova_poshta">{{ __('Nova Poshta') }}</flux:select.option>
                    <flux:select.option value="courier">{{ __('Courier') }}</flux:select.option>
                </flux:select>
            </flux:field>

            <flux:field>
                <flux:label>{{ __('TTN (tracking)') }}</flux:label>
                <flux:input wire:model.blur="order.ttn" :placeholder="__('Nova Poshta TTN…')" />
            </flux:field>
        </div>

        <div class="mt-4 grid grid-cols-1 md:grid-cols-2 gap-4">
            <flux:field>
                <flux:label>{{ __('Client Description') }}</flux:label>
                <flux:textarea wire:model.blur="order.client_description" rows="2" :placeholder="__('Visible to client…')" />
            </flux:field>
            <flux:field>
                <flux:label>{{ __('Internal Notes') }}</flux:label>
                <flux:textarea wire:model.blur="order.internal_notes" rows="2" :placeholder="__('Internal only…')" />
            </flux:field>
        </div>
    </flux:card>

    {{-- Items section --}}
    <flux:card>
        <div class="flex items-center justify-between mb-4">
            <flux:heading size="sm">{{ __('Items') }}</flux:heading>
        </div>

        @if ($order->items->isNotEmpty())
            <flux:table class="mb-4">
                <flux:table.columns>
                    <flux:table.column>{{ __('Name') }}</flux:table.column>
                    <flux:table.column>{{ __('Type') }}</flux:table.column>
                    <flux:table.column>{{ __('Qty') }}</flux:table.column>
                    <flux:table.column>{{ __('Price') }}</flux:table.column>
                    <flux:table.column></flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @foreach ($order->items as $item)
                        <livewire:orders.items.order-item-row
                            :item="$item"
                            :key="'row-'.$item->id"
                        />
                    @endforeach
                </flux:table.rows>
            </flux:table>
        @else
            <p class="text-sm text-zinc-400 mb-4">{{ __('No items yet.') }}</p>
        @endif

        {{-- Total --}}
        <div class="border-t pt-3 flex items-center justify-between">
            <div class="flex items-center gap-4">
                <span class="text-sm text-zinc-500">{{ __('Calculated:') }}</span>
                <x-money :kopecks="$order->getRawOriginal('total_calculated')" />

                @if ($isAdmin)
                    <span class="text-sm text-zinc-500 ml-4">{{ __('Override:') }}</span>
                    <x-money-input wire:model.live="totalOverride" />
                    @if ($totalOverride !== null)
                        <flux:button
                            size="sm"
                            variant="ghost"
                            wire:click="$set('totalOverride', null)"
                            class="text-xs text-zinc-400 hover:text-red-500"
                        >{{ __('Clear') }}</flux:button>
                    @endif
                @endif
            </div>
            <div class="text-right">
                <span class="text-sm text-zinc-500">{{ __('Total:') }}</span>
                <span class="ml-2 text-lg font-semibold"><x-money :kopecks="$order->effective_total" /></span>
            </div>
        </div>

        {{-- Add custom item --}}
        <div class="mt-4 border-t pt-4">
            <livewire:orders.items.custom-item-form
                :orderId="$order->id"
                :key="'custom-form-'.$order->id"
            />
        </div>
    </flux:card>

    {{-- Payments --}}
    <flux:card>
        <livewire:payments.payment-list
            :order="$order"
            :key="'payments-'.$order->id"
        />
    </flux:card>

    {{-- Audit log (admin only) --}}
    @if ($isAdmin && $order->logs->isNotEmpty())
        <flux:card>
            <x-orders.audit-log :logs="$order->logs" :isAdmin="$isAdmin" />
        </flux:card>
    @endif
</div>
