@php
    $pricingModelLabels = [
        'per_size'   => __('Per Size'),
        'two_sided'  => __('Two Sided'),
        'sra3_sheet' => __('SRA3 Sheet'),
        'per_unit'   => __('Per Unit'),
    ];
@endphp

<div>
    <div class="flex items-center justify-between mb-6">
        <flux:heading size="xl">{{ __('Custom Services') }}</flux:heading>
        <flux:button variant="primary" wire:click="openForm()" icon="plus">{{ __('New Service') }}</flux:button>
    </div>

    <div class="mb-4">
        <flux:input wire:model.live.debounce.300ms="search" :placeholder="__('Search by name…')" icon="magnifying-glass" />
    </div>

    <flux:table :paginate="$services">
        <flux:table.columns>
            <flux:table.column>{{ __('Name') }}</flux:table.column>
            <flux:table.column>{{ __('Pricing Model') }}</flux:table.column>
            <flux:table.column>{{ __('Default') }}</flux:table.column>
            <flux:table.column>{{ __('Status') }}</flux:table.column>
            <flux:table.column></flux:table.column>
        </flux:table.columns>
        <flux:table.rows>
            @forelse ($services as $service)
                <flux:table.row :key="$service->id" class="{{ $service->archived_at ? 'opacity-50' : '' }}">
                    <flux:table.cell class="{{ $service->archived_at ? 'line-through' : '' }}">
                        {{ $service->name }}
                    </flux:table.cell>
                    <flux:table.cell>
                        <flux:badge size="sm" color="blue">{{ $pricingModelLabels[$service->pricing_model] ?? $service->pricing_model }}</flux:badge>
                    </flux:table.cell>
                    <flux:table.cell>
                        @if ($service->is_default)
                            <flux:badge size="sm" color="orange">{{ __('Default') }}</flux:badge>
                        @endif
                    </flux:table.cell>
                    <flux:table.cell>
                        @if ($service->archived_at)
                            <flux:badge color="zinc" size="sm">{{ __('Archived') }}</flux:badge>
                        @else
                            <flux:badge color="green" size="sm">{{ __('Active') }}</flux:badge>
                        @endif
                    </flux:table.cell>
                    <flux:table.cell align="end">
                        <div class="flex items-center gap-2 justify-end">
                            <flux:button size="sm" variant="ghost" wire:click="expandPrices({{ $service->id }})" icon="chevron-down">{{ __('Prices') }}</flux:button>
                            @if ($service->archived_at)
                                <flux:button size="sm" variant="ghost" wire:click="restore({{ $service->id }})" wire:confirm="{{ __('Restore :name?', ['name' => $service->name]) }}">{{ __('Restore') }}</flux:button>
                            @else
                                <flux:button size="sm" variant="ghost" wire:click="openForm({{ $service->id }})" icon="pencil-square"></flux:button>
                                <flux:button size="sm" variant="ghost" wire:click="archive({{ $service->id }})" wire:confirm="{{ __('Archive :name?', ['name' => $service->name]) }}">{{ __('Archive') }}</flux:button>
                            @endif
                        </div>
                    </flux:table.cell>
                </flux:table.row>

                @if ($expandedServiceId === $service->id)
                    <flux:table.row :key="'prices-' . $service->id">
                        <flux:table.cell colspan="5" class="bg-zinc-50 dark:bg-zinc-800/50 p-4">
                            <div class="text-sm font-medium mb-3 text-zinc-600 dark:text-zinc-300">{{ __('Prices for :name', ['name' => $service->name]) }}</div>

                            @if ($service->prices->isNotEmpty())
                                <table class="w-full text-sm mb-4">
                                    <thead>
                                        <tr class="text-zinc-400 text-left">
                                            <th class="pb-2">{{ __('Format') }}</th>
                                            <th class="pb-2">{{ __('Pricing Model') }}</th>
                                            <th class="pb-2">{{ __('Side') }}</th>
                                            <th class="pb-2 text-right">{{ __('Price') }}</th>
                                            <th class="pb-2"></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($service->prices as $price)
                                            <tr wire:key="price-{{ $price->id }}" class="border-t border-zinc-200 dark:border-zinc-700">
                                                <td class="py-1">{{ $price->format?->name ?? '—' }}</td>
                                                <td class="py-1">{{ $pricingModelLabels[$price->pricing_model] ?? $price->pricing_model }}</td>
                                                <td class="py-1">{{ $price->side ?? '—' }}</td>
                                                <td class="py-1 text-right">{{ number_format($price->getRawOriginal('price') / 100, 2) }} ₴</td>
                                                <td class="py-1 text-right">
                                                    <flux:button size="xs" variant="ghost" wire:click="removePrice({{ $price->id }})" wire:confirm="{{ __('Remove this price?') }}">{{ __('Remove') }}</flux:button>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            @else
                                <p class="text-zinc-400 text-sm mb-4">{{ __('No prices defined yet.') }}</p>
                            @endif

                            <div class="flex gap-2 items-end flex-wrap">
                                <flux:field class="flex-1 min-w-32">
                                    <flux:label>{{ __('Format') }}</flux:label>
                                    <flux:select wire:model="newPriceFormatId">
                                        <flux:select.option value="">{{ __('Select…') }}</flux:select.option>
                                        @foreach ($formats as $format)
                                            <flux:select.option value="{{ $format->id }}">{{ $format->name }}</flux:select.option>
                                        @endforeach
                                    </flux:select>
                                </flux:field>

                                <flux:field class="w-36">
                                    <flux:label>{{ __('Pricing Model') }}</flux:label>
                                    <flux:select wire:model="newPricePricingModel">
                                        @foreach ($pricingModelLabels as $value => $label)
                                            <flux:select.option value="{{ $value }}">{{ $label }}</flux:select.option>
                                        @endforeach
                                    </flux:select>
                                </flux:field>

                                <flux:field class="w-28">
                                    <flux:label>{{ __('Side') }}</flux:label>
                                    <flux:select wire:model="newPriceSide">
                                        <flux:select.option value="">—</flux:select.option>
                                        <flux:select.option value="long">{{ __('Long') }}</flux:select.option>
                                        <flux:select.option value="short">{{ __('Short') }}</flux:select.option>
                                    </flux:select>
                                </flux:field>

                                <div class="w-40">
                                    <x-money-input wire:model="newPriceAmount" :label="__('Price')" />
                                </div>

                                <flux:button size="sm" variant="primary" wire:click="addPrice({{ $service->id }})">{{ __('Add') }}</flux:button>
                            </div>
                        </flux:table.cell>
                    </flux:table.row>
                @endif
            @empty
                <flux:table.row>
                    <flux:table.cell colspan="5" class="text-center text-zinc-400 py-8">{{ __('No custom services found.') }}</flux:table.cell>
                </flux:table.row>
            @endforelse
        </flux:table.rows>
    </flux:table>
</div>
