<div>
    <flux:modal name="paper-form" class="md:w-96">
        <flux:heading size="lg" class="mb-6">{{ $modelId ? __('Edit Paper') : __('New Paper') }}</flux:heading>

        <form wire:submit="save" class="flex flex-col gap-4">
            <flux:field>
                <flux:label>{{ __('Name') }}</flux:label>
                <flux:input wire:model="name" :placeholder="__('Paper name')" required />
                <flux:error name="name" />
            </flux:field>

            <flux:field>
                <flux:label>{{ __('Weight (gsm)') }}</flux:label>
                <flux:input wire:model="weightGsm" :placeholder="__('e.g. 130')" />
                <flux:error name="weightGsm" />
            </flux:field>

            <x-money-input wire:model="pricePerSheet" :label="__('Price per sheet')" />
            <x-money-input wire:model="deliveryCost" :label="__('Delivery cost')" />

            <div class="flex gap-2 justify-end mt-2">
                <flux:button type="button" variant="ghost" x-on:click="$flux.modal('paper-form').close()">{{ __('Cancel') }}</flux:button>
                <flux:button type="submit" variant="primary">{{ __('Save') }}</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
