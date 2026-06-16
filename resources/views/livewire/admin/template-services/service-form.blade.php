<div>
    <flux:modal name="template-service-form" class="md:w-96">
        <flux:heading size="lg" class="mb-6">{{ $modelId ? __('Edit Template Service') : __('New Template Service') }}</flux:heading>

        <form wire:submit="save" class="flex flex-col gap-4">
            <flux:field>
                <flux:label>{{ __('Name') }}</flux:label>
                <flux:input wire:model="name" :placeholder="__('Service name')" required />
                <flux:error name="name" />
            </flux:field>

            <x-money-input wire:model="price" :label="__('Price')" />

            <div class="flex gap-2 justify-end mt-2">
                <flux:button type="button" variant="ghost" x-on:click="$flux.modal('template-service-form').close()">{{ __('Cancel') }}</flux:button>
                <flux:button type="submit" variant="primary">{{ __('Save') }}</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
