<div class="space-y-6">
    {{-- Section 1: Basic Info --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <flux:field class="md:col-span-2">
            <flux:label>{{ __('Item Name') }}</flux:label>
            <flux:input wire:model="name" :placeholder="__('Custom Item')" />
            <flux:error name="name" />
        </flux:field>

        <flux:field>
            <flux:label>{{ __('Format') }}</flux:label>
            <flux:select wire:model.live="formatId">
                <flux:select.option value="">{{ __('— Select format —') }}</flux:select.option>
                @foreach ($formats as $format)
                    <flux:select.option value="{{ $format->id }}">
                        {{ $format->name }} ({{ $format->units_per_sra3_sheet }}up)
                    </flux:select.option>
                @endforeach
            </flux:select>
            <flux:error name="formatId" />
        </flux:field>

        <flux:field>
            <flux:label>{{ __('Paper') }}</flux:label>
            <flux:select wire:model.live="paperId">
                <flux:select.option value="">{{ __('— Select paper —') }}</flux:select.option>
                @foreach ($papers as $paper)
                    <flux:select.option value="{{ $paper->id }}">
                        {{ $paper->name }}@if($paper->weight_gsm) ({{ $paper->weight_gsm }})@endif
                    </flux:select.option>
                @endforeach
            </flux:select>
            <flux:error name="paperId" />
        </flux:field>

        <flux:field>
            <flux:label>{{ __('Actual Quantity') }}</flux:label>
            <flux:input type="number" wire:model.live="actualQuantity" min="1" />
            <flux:error name="actualQuantity" />
        </flux:field>

        @if ($printQuantity > 0)
            <div class="flex items-end pb-1">
                <p class="text-sm text-zinc-500 dark:text-zinc-400">
                    {{ __('Print run:') }} <span class="font-medium text-zinc-700 dark:text-zinc-200">{{ number_format($printQuantity) }}</span> {{ __('pcs') }}
                </p>
            </div>
        @endif
    </div>

    {{-- Section 2: Designer --}}
    <flux:field>
        <flux:label>{{ __('Assigned Designer') }}</flux:label>
        <flux:select wire:model="designerId">
            <flux:select.option value="">{{ __('— None —') }}</flux:select.option>
            @foreach ($designers as $designer)
                <flux:select.option value="{{ $designer->id }}">{{ $designer->name }}</flux:select.option>
            @endforeach
        </flux:select>
        <flux:error name="designerId" />
    </flux:field>

    {{-- Section 3: Services --}}
    <div>
        <div class="flex items-center justify-between mb-2">
            <flux:heading size="sm">{{ __('Services') }}</flux:heading>
            <flux:button type="button" size="sm" icon="plus" wire:click="$set('showAddService', true)">
                {{ __('Add Service') }}
            </flux:button>
        </div>

        @if ($attachedServices->isNotEmpty())
            <flux:table>
                <flux:table.columns>
                    <flux:table.column>{{ __('Service') }}</flux:table.column>
                    <flux:table.column>{{ __('Model') }}</flux:table.column>
                    <flux:table.column>{{ __('Price') }}</flux:table.column>
                    <flux:table.column>{{ __('Cost') }}</flux:table.column>
                    <flux:table.column></flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @foreach ($attachedServices as $svc)
                        <flux:table.row wire:key="svc-{{ $svc->id }}">
                            <flux:table.cell>{{ $svc->service_name_snapshot }}</flux:table.cell>
                            <flux:table.cell>
                                <flux:badge size="sm" variant="outline">{{ $svc->pricing_model_snapshot }}</flux:badge>
                            </flux:table.cell>
                            <flux:table.cell>{{ number_format($svc->price_snapshot, 2) }} ₴</flux:table.cell>
                            <flux:table.cell>{{ number_format($svc->calculated_cost, 2) }} ₴</flux:table.cell>
                            <flux:table.cell>
                                <flux:button
                                    type="button"
                                    size="sm"
                                    variant="ghost"
                                    icon="trash"
                                    wire:click="removeService({{ $svc->id }})"
                                    wire:confirm="{{ __('Remove this service?') }}"
                                />
                            </flux:table.cell>
                        </flux:table.row>
                    @endforeach
                </flux:table.rows>
            </flux:table>
        @else
            <p class="text-sm text-zinc-400 py-2">{{ __('No services attached.') }}</p>
        @endif

        {{-- Add Service Modal --}}
        <flux:modal wire:model="showAddService" class="md:w-96">
            <flux:heading size="lg" class="mb-4">{{ __('Add Service') }}</flux:heading>

            <div class="flex flex-col gap-4">
                <flux:field>
                    <flux:label>{{ __('Service') }}</flux:label>
                    <flux:select wire:model.live="addServiceId">
                        <flux:select.option value="">{{ __('— Select service —') }}</flux:select.option>
                        @foreach ($availableServices as $svc)
                            <flux:select.option value="{{ $svc->id }}">
                                {{ $svc->name }} ({{ $svc->pricing_model }})
                            </flux:select.option>
                        @endforeach
                    </flux:select>
                    <flux:error name="addServiceId" />
                </flux:field>

                @php
                    $selectedSvcModel = $availableServices->firstWhere('id', $addServiceId)?->pricing_model;
                @endphp

                @if ($selectedSvcModel === 'two_sided')
                    <flux:field>
                        <flux:label>{{ __('Side') }}</flux:label>
                        <flux:radio.group wire:model="addServiceSide">
                            <flux:radio value="front" :label="__('Front')" />
                            <flux:radio value="back" :label="__('Back')" />
                        </flux:radio.group>
                        <flux:error name="addServiceSide" />
                    </flux:field>
                @endif

                @if ($selectedSvcModel === 'per_unit')
                    <flux:field>
                        <flux:label>{{ __('Quantity') }}</flux:label>
                        <flux:input type="number" wire:model="addServiceManualQty" min="1" />
                        <flux:error name="addServiceManualQty" />
                    </flux:field>
                @endif

                <div class="flex gap-2 justify-end mt-2">
                    <flux:button type="button" variant="ghost" wire:click="$set('showAddService', false)">{{ __('Cancel') }}</flux:button>
                    <flux:button type="button" variant="primary" wire:click="addService">{{ __('Add') }}</flux:button>
                </div>
            </div>
        </flux:modal>
    </div>

    {{-- Section 4: Price --}}
    <div class="border border-zinc-200 dark:border-zinc-700 rounded-lg p-4 space-y-3">
        <div class="flex items-center justify-between">
            <span class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('Calculated price') }}</span>
            <span class="text-lg font-semibold">{{ number_format($priceCalculated / 100, 2) }} ₴</span>
        </div>

        <div>
            <div class="flex items-center gap-2 mb-1">
                <span class="text-sm font-medium">{{ __('Price Override') }}</span>
                @if ($priceOverride !== null)
                    <flux:button
                        type="button"
                        size="xs"
                        variant="ghost"
                        wire:click="$set('priceOverride', null)"
                        class="text-xs text-zinc-400 hover:text-red-500"
                    >{{ __('Reset') }}</flux:button>
                @endif
            </div>
            <x-money-input wire:model="priceOverride" error="priceOverride" />
        </div>
    </div>

    {{-- Section 5: Description --}}
    <flux:field>
        <flux:label>{{ __('Client Description') }}</flux:label>
        <flux:textarea wire:model="clientDescription" rows="3" :placeholder="__('Notes visible to client…')" />
        <flux:error name="clientDescription" />
    </flux:field>

    {{-- Actions --}}
    <div class="flex gap-2 justify-end pt-2">
        <flux:button type="button" variant="ghost" wire:click="$dispatch('cancel-custom-item')">{{ __('Cancel') }}</flux:button>
        <flux:button type="button" variant="primary" wire:click="save" wire:loading.attr="disabled">
            <span wire:loading.remove wire:target="save">{{ $item ? __('Update Item') : __('Add Item') }}</span>
            <span wire:loading wire:target="save">{{ __('Saving…') }}</span>
        </flux:button>
    </div>
</div>
