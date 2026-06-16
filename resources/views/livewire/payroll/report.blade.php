<div class="space-y-6">
    {{-- Filter bar --}}
    <div class="flex flex-wrap gap-3 items-end">
        <flux:field class="w-52">
            <flux:label>{{ __('Designer') }}</flux:label>
            <flux:select wire:model="designerIdFilter">
                <flux:select.option value="">{{ __('All designers') }}</flux:select.option>
                @foreach ($designers as $designer)
                    <flux:select.option :value="$designer->id">{{ $designer->name }}</flux:select.option>
                @endforeach
            </flux:select>
        </flux:field>

        <flux:field class="w-44">
            <flux:label>{{ __('Period') }}</flux:label>
            <flux:input type="month" wire:model="periodFilter" />
        </flux:field>

        <flux:button wire:click="applyFilters" variant="primary">{{ __('Apply') }}</flux:button>
    </div>

    {{-- Results --}}
    @if ($grouped->isEmpty())
        <flux:callout variant="info" icon="information-circle">
            <flux:callout.text>{{ __('No payroll records for the selected filters.') }}</flux:callout.text>
        </flux:callout>
    @else
        @foreach ($grouped as $group)
            <flux:card>
                <div class="flex items-center justify-between mb-3">
                    <flux:heading size="lg">{{ $group['designer']?->name ?? __('Unknown Designer') }}</flux:heading>
                    <span class="text-sm font-medium text-zinc-500">
                        {{ __('Total:') }} <span class="font-mono font-semibold text-zinc-800 dark:text-zinc-100">
                            {{ \App\Support\Money::format($group['total']) }} ₴
                        </span>
                    </span>
                </div>

                <flux:table>
                    <flux:table.columns>
                        <flux:table.column>{{ __('Period') }}</flux:table.column>
                        <flux:table.column>{{ __('Order') }}</flux:table.column>
                        <flux:table.column>{{ __('Item') }}</flux:table.column>
                        <flux:table.column>{{ __('Amount') }}</flux:table.column>
                    </flux:table.columns>
                    <flux:table.rows>
                        @foreach ($group['items'] as $record)
                            <flux:table.row :key="$record->id">
                                <flux:table.cell class="text-sm text-zinc-500">{{ $record->period }}</flux:table.cell>
                                <flux:table.cell>
                                    @if ($record->orderItem?->order_id)
                                        <a href="{{ route('orders.show', $record->orderItem->order_id) }}" class="hover:underline text-sm">
                                            #{{ $record->orderItem->order_id }}
                                        </a>
                                    @else
                                        <span class="text-zinc-400">—</span>
                                    @endif
                                </flux:table.cell>
                                <flux:table.cell class="text-sm">{{ $record->orderItem?->name_snapshot }}</flux:table.cell>
                                <flux:table.cell class="font-mono text-sm">
                                    {{ \App\Support\Money::format($record->getRawOriginal('amount')) }} ₴
                                </flux:table.cell>
                            </flux:table.row>
                        @endforeach
                    </flux:table.rows>
                </flux:table>
            </flux:card>
        @endforeach
    @endif
</div>
