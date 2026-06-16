<div class="max-w-2xl space-y-6">
    {{-- Client select --}}
    <flux:card>
        <flux:heading size="sm" class="mb-4">{{ __('Client') }}</flux:heading>
        <livewire:orders.client-select />
        @if ($clientId)
            <p class="mt-2 text-sm text-green-600 dark:text-green-400">{{ __('Client ID :id selected.', ['id' => $clientId]) }}</p>
        @endif
    </flux:card>

    {{-- Order details --}}
    <flux:card class="space-y-4">
        <flux:heading size="sm">{{ __('Order Details') }}</flux:heading>

        <flux:field>
            <flux:label>{{ __('Manager') }}</flux:label>
            <flux:select wire:model="managerId">
                @foreach ($managers as $manager)
                    <flux:select.option :value="$manager->id">{{ $manager->name }}</flux:select.option>
                @endforeach
            </flux:select>
            <flux:error name="managerId" />
        </flux:field>

        <flux:field>
            <flux:label>{{ __('Deadline') }}</flux:label>
            <flux:input type="date" wire:model="deadline" />
            <flux:error name="deadline" />
        </flux:field>

        <flux:field>
            <flux:label>{{ __('Delivery Type') }}</flux:label>
            <flux:select wire:model="deliveryType">
                <flux:select.option value="">{{ __('— None —') }}</flux:select.option>
                <flux:select.option value="pickup">{{ __('Pickup') }}</flux:select.option>
                <flux:select.option value="nova_poshta">{{ __('Nova Poshta') }}</flux:select.option>
                <flux:select.option value="courier">{{ __('Courier') }}</flux:select.option>
            </flux:select>
            <flux:error name="deliveryType" />
        </flux:field>

        <flux:field>
            <flux:label>{{ __('Internal Notes') }}</flux:label>
            <flux:textarea wire:model="internalNotes" rows="3" :placeholder="__('Internal notes (not visible to client)…')" />
            <flux:error name="internalNotes" />
        </flux:field>
    </flux:card>

    <div class="flex gap-3">
        <flux:button
            type="button"
            variant="primary"
            wire:click="save"
            wire:loading.attr="disabled"
        >
            <span wire:loading.remove wire:target="save">{{ __('Create Order') }}</span>
            <span wire:loading wire:target="save">{{ __('Creating…') }}</span>
        </flux:button>
        <flux:button variant="ghost" href="{{ route('orders.index') }}" wire:navigate>{{ __('Cancel') }}</flux:button>
    </div>
</div>
