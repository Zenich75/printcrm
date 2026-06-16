<div>
    <flux:modal name="client-form" class="md:w-96">
        <flux:heading size="lg" class="mb-6">{{ $modelId ? __('Edit Client') : __('New Client') }}</flux:heading>

        <form wire:submit="save" class="flex flex-col gap-4">
            <flux:field>
                <flux:label>{{ __('Name') }}</flux:label>
                <flux:input wire:model="name" :placeholder="__('Client name')" required />
                <flux:error name="name" />
            </flux:field>

            <flux:field>
                <flux:label>{{ __('Company') }}</flux:label>
                <flux:input wire:model="company" :placeholder="__('Company name')" />
                <flux:error name="company" />
            </flux:field>

            <flux:field>
                <flux:label>{{ __('Phone') }}</flux:label>
                <flux:input wire:model="phone" type="tel" :placeholder="__('+380…')" />
                <flux:error name="phone" />
            </flux:field>

            <flux:field>
                <flux:label>{{ __('Email') }}</flux:label>
                <flux:input wire:model="email" type="email" placeholder="email@example.com" />
                <flux:error name="email" />
            </flux:field>

            <div class="flex gap-2 justify-end mt-2">
                <flux:button type="button" variant="ghost" x-on:click="$flux.modal('client-form').close()">{{ __('Cancel') }}</flux:button>
                <flux:button type="submit" variant="primary">{{ __('Save') }}</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
