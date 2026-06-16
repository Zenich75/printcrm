<div class="space-y-4">
    <div class="flex items-center justify-between">
        <flux:heading size="lg">{{ __('Payments') }}</flux:heading>

        @if ($isAdmin)
            <flux:modal.trigger name="add-payment">
                <flux:button variant="primary" icon="plus" size="sm">{{ __('Add Payment') }}</flux:button>
            </flux:modal.trigger>
        @endif
    </div>

    <flux:table>
        <flux:table.columns>
            <flux:table.column>{{ __('Date') }}</flux:table.column>
            <flux:table.column>{{ __('Amount') }}</flux:table.column>
            <flux:table.column>{{ __('Source') }}</flux:table.column>
            <flux:table.column>{{ __('Description') }}</flux:table.column>
            @if ($isAdmin)
                <flux:table.column></flux:table.column>
            @endif
        </flux:table.columns>
        <flux:table.rows>
            @forelse ($payments as $payment)
                <flux:table.row :key="$payment->id">
                    <flux:table.cell class="text-sm">
                        {{ $payment->transaction_date?->format('d.m.Y') }}
                    </flux:table.cell>
                    <flux:table.cell class="font-mono">
                        {{ \App\Support\Money::format($payment->getRawOriginal('amount')) }} ₴
                    </flux:table.cell>
                    <flux:table.cell>
                        @if ($payment->bankTransaction)
                            <flux:badge color="blue" size="sm">{{ __('Bank') }}</flux:badge>
                        @else
                            <flux:badge color="zinc" size="sm">{{ __('Manual') }}</flux:badge>
                        @endif
                    </flux:table.cell>
                    <flux:table.cell class="text-sm text-zinc-500 max-w-xs truncate">
                        {{ $payment->payer_description }}
                    </flux:table.cell>
                    @if ($isAdmin)
                        <flux:table.cell align="end">
                            <flux:button
                                size="sm"
                                variant="ghost"
                                icon="trash"
                                wire:click="deletePayment({{ $payment->id }})"
                                wire:confirm="{{ __('Remove this payment?') }}"
                            ></flux:button>
                        </flux:table.cell>
                    @endif
                </flux:table.row>
            @empty
                <flux:table.row>
                    <flux:table.cell colspan="{{ $isAdmin ? 5 : 4 }}" class="text-center text-zinc-400 py-6">
                        {{ __('No payments recorded.') }}
                    </flux:table.cell>
                </flux:table.row>
            @endforelse
        </flux:table.rows>
    </flux:table>

    {{-- Totals row --}}
    <div class="flex justify-end gap-6 text-sm font-medium border-t pt-3">
        <span>{{ __('Paid:') }} <span class="font-mono">{{ \App\Support\Money::format($paid) }} ₴</span></span>
        <span>{{ __('Total:') }} <span class="font-mono">{{ \App\Support\Money::format($total) }} ₴</span></span>
        @php
            $statusColor = match ($order->payment_status) {
                'paid'     => 'green',
                'partial'  => 'yellow',
                'overpaid' => 'red',
                default    => 'zinc',
            };
        @endphp
        <flux:badge :color="$statusColor" size="sm">{{ __(ucfirst($order->payment_status)) }}</flux:badge>
    </div>

    {{-- Add payment modal (admin only) --}}
    @if ($isAdmin)
        <flux:modal name="add-payment" class="w-96">
            <div class="space-y-4">
                <flux:heading>{{ __('Add Payment') }}</flux:heading>

                <x-money-input wire:model="newAmount" :label="__('Amount')" />

                <flux:field>
                    <flux:label>{{ __('Date') }}</flux:label>
                    <flux:input type="date" wire:model="newDate" />
                    <flux:error name="newDate" />
                </flux:field>

                <flux:field>
                    <flux:label>{{ __('Description') }}</flux:label>
                    <flux:input wire:model="newDescription" :placeholder="__('Optional')" />
                    <flux:error name="newDescription" />
                </flux:field>

                <div class="flex justify-end gap-2">
                    <flux:modal.close>
                        <flux:button variant="ghost">{{ __('Cancel') }}</flux:button>
                    </flux:modal.close>
                    <flux:button variant="primary" wire:click="addPayment">{{ __('Save') }}</flux:button>
                </div>
            </div>
        </flux:modal>
    @endif
</div>
