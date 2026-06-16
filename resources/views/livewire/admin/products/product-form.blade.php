<div>
    <flux:modal name="product-form" class="md:w-96">
        <flux:heading size="lg" class="mb-6">{{ $modelId ? __('Edit Product') : __('New Product') }}</flux:heading>

        <form wire:submit="save" class="flex flex-col gap-4">
            <flux:field>
                <flux:label>{{ __('Name') }}</flux:label>
                <flux:input wire:model="name" :placeholder="__('Product name')" required />
                <flux:error name="name" />
            </flux:field>

            <flux:field>
                <flux:label>{{ __('SKU') }}</flux:label>
                <flux:input wire:model="sku" :placeholder="__('Optional SKU')" />
                <flux:error name="sku" />
            </flux:field>

            <x-money-input wire:model="price" :label="__('Price')" />

            <x-money-input wire:model="fixedMarkup" :label="__('Fixed Markup')" />

            <div class="flex gap-2 justify-end mt-2">
                <flux:button type="button" variant="ghost" x-on:click="$flux.modal('product-form').close()">{{ __('Cancel') }}</flux:button>
                <flux:button type="submit" variant="primary">{{ __('Save') }}</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
