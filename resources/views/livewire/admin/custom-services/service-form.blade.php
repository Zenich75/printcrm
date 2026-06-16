@php
    $modeLabels = [
        'per_size'   => __('Per Size'),
        'two_sided'  => __('Two Sided'),
        'sra3_sheet' => __('SRA3 Sheet'),
        'per_unit'   => __('Per Unit'),
    ];
@endphp

<div>
    <flux:modal name="custom-service-form" class="w-full max-w-lg">
        <flux:heading size="lg" class="mb-6">{{ $modelId ? __('Edit Custom Service') : __('New Custom Service') }}</flux:heading>

        <form wire:submit="save" class="flex flex-col gap-4">
            <flux:field>
                <flux:label>{{ __('Name') }}</flux:label>
                <flux:input wire:model="name" :placeholder="__('Service name')" required />
                <flux:error name="name" />
            </flux:field>

            {{-- Pricing model selector + price tables share Alpine state --}}
            <div x-data="{ mode: @js($pricingModel) }">

                <flux:field>
                    <flux:label>{{ __('Pricing Model') }}</flux:label>
                    <flux:select
                        wire:model="pricingModel"
                        x-on:change="mode = $event.target.value"
                    >
                        @foreach ($modeLabels as $value => $label)
                            <flux:select.option value="{{ $value }}">{{ $label }}</flux:select.option>
                        @endforeach
                    </flux:select>
                    <flux:error name="pricingModel" />
                </flux:field>

                @if ($formats->isNotEmpty())
                    <div class="mt-3">
                        <div class="text-sm font-medium text-zinc-500 dark:text-zinc-400 mb-2">{{ __('Prices') }}</div>

                        {{-- per_size: one price per format --}}
                        <div x-show="mode === 'per_size'" x-cloak>
                            <table class="w-full text-sm">
                                <thead>
                                    <tr class="text-zinc-400 text-xs text-left">
                                        <th class="pb-1.5 font-normal">{{ __('Format') }}</th>
                                        <th class="pb-1.5 text-right font-normal w-32">{{ __('Price') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($formats as $format)
                                        <tr wire:key="pf-per_size-{{ $format->id }}" class="border-t border-zinc-100 dark:border-zinc-700">
                                            <td class="py-1.5 pr-3 text-zinc-600 dark:text-zinc-300">{{ $format->name }}</td>
                                            <td class="py-1.5 text-right">
                                                <flux:input
                                                    type="number"
                                                    step="0.01"
                                                    min="0"
                                                    wire:model="prices.per_size.{{ $format->id }}"
                                                    class="w-28 text-right"
                                                    placeholder="0.00"
                                                />
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        {{-- sra3_sheet / per_unit: single format-independent price --}}
                        @foreach (['sra3_sheet', 'per_unit'] as $m)
                            <div x-show="mode === '{{ $m }}'" x-cloak>
                                <flux:field>
                                    <flux:label>{{ __('Price') }}</flux:label>
                                    <flux:input
                                        type="number"
                                        step="0.01"
                                        min="0"
                                        wire:model="prices.{{ $m }}"
                                        class="w-40"
                                        placeholder="0.00"
                                    />
                                    <flux:error name="prices.{{ $m }}" />
                                </flux:field>
                            </div>
                        @endforeach

                        {{-- Two Sided --}}
                        <div x-show="mode === 'two_sided'" x-cloak>
                            <table class="w-full text-sm">
                                <thead>
                                    <tr class="text-zinc-400 text-xs text-left">
                                        <th class="pb-1.5 font-normal">{{ __('Format') }}</th>
                                        <th class="pb-1.5 text-right font-normal w-28">{{ __('Long') }}</th>
                                        <th class="pb-1.5 text-right font-normal w-28 pl-2">{{ __('Short') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($formats as $format)
                                        <tr wire:key="pf-two_sided-{{ $format->id }}" class="border-t border-zinc-100 dark:border-zinc-700">
                                            <td class="py-1.5 pr-3 text-zinc-600 dark:text-zinc-300">{{ $format->name }}</td>
                                            <td class="py-1.5 text-right">
                                                <flux:input
                                                    type="number"
                                                    step="0.01"
                                                    min="0"
                                                    wire:model="prices.two_sided.{{ $format->id }}.long"
                                                    class="w-24 text-right"
                                                    placeholder="0.00"
                                                />
                                            </td>
                                            <td class="py-1.5 text-right pl-2">
                                                <flux:input
                                                    type="number"
                                                    step="0.01"
                                                    min="0"
                                                    wire:model="prices.two_sided.{{ $format->id }}.short"
                                                    class="w-24 text-right"
                                                    placeholder="0.00"
                                                />
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif
            </div>

            <flux:field>
                <flux:checkbox wire:model="isDefault" :label="__('Add to new custom items by default')" />
                <flux:error name="isDefault" />
            </flux:field>

            <flux:field>
                <flux:checkbox wire:model="includeInDescription" :label="__('Include in client description')" />
                <flux:error name="includeInDescription" />
            </flux:field>

            <div class="flex gap-2 justify-end mt-2">
                <flux:button type="button" variant="ghost" x-on:click="$flux.modal('custom-service-form').close()">{{ __('Cancel') }}</flux:button>
                <flux:button type="submit" variant="primary">{{ __('Save') }}</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
