<div>
    <flux:modal name="format-form" class="md:w-96">
        <flux:heading size="lg" class="mb-6">{{ $modelId ? __('Edit Format') : __('New Format') }}</flux:heading>

        <form wire:submit="save" class="flex flex-col gap-4">
            <flux:field>
                <flux:label>{{ __('Name') }}</flux:label>
                <flux:input wire:model="name" :placeholder="__('e.g. A4')" required />
                <flux:error name="name" />
            </flux:field>

            <div class="grid grid-cols-2 gap-4">
                <flux:field>
                    <flux:label>{{ __('Width (mm)') }}</flux:label>
                    <flux:input wire:model="widthMm" type="number" min="1" step="1" required />
                    <flux:error name="widthMm" />
                </flux:field>

                <flux:field>
                    <flux:label>{{ __('Height (mm)') }}</flux:label>
                    <flux:input wire:model="heightMm" type="number" min="1" step="1" required />
                    <flux:error name="heightMm" />
                </flux:field>
            </div>

            <flux:field>
                <flux:label>{{ __('Units per SRA3 sheet') }}</flux:label>
                <flux:input wire:model="unitsPerSra3Sheet" type="number" min="1" step="1" required />
                <flux:error name="unitsPerSra3Sheet" />
            </flux:field>

            <div class="flex gap-2 justify-end mt-2">
                <flux:button type="button" variant="ghost" x-on:click="$flux.modal('format-form').close()">{{ __('Cancel') }}</flux:button>
                <flux:button type="submit" variant="primary">{{ __('Save') }}</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
