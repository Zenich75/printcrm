<div>
    <flux:modal name="user-form" class="md:w-96">
        <flux:heading size="lg" class="mb-6">{{ $modelId ? __('Edit User') : __('New User') }}</flux:heading>

        @if ($generatedPassword)
            <flux:callout variant="success" icon="key" class="mb-4">
                <flux:callout.text>
                    {{ __('User created. Temporary password:') }} <strong>{{ $generatedPassword }}</strong>
                </flux:callout.text>
            </flux:callout>
        @endif

        <form wire:submit="save" class="flex flex-col gap-4">
            <flux:field>
                <flux:label>{{ __('Name') }}</flux:label>
                <flux:input wire:model="name" :placeholder="__('Full name')" required />
                <flux:error name="name" />
            </flux:field>

            <flux:field>
                <flux:label>{{ __('Email') }}</flux:label>
                <flux:input wire:model="email" type="email" placeholder="user@example.com" required />
                <flux:error name="email" />
            </flux:field>

            <flux:field>
                <flux:label>{{ __('Phone') }}</flux:label>
                <flux:input wire:model="phone" type="tel" :placeholder="__('+380…')" />
                <flux:error name="phone" />
            </flux:field>

            <flux:field>
                <flux:label>{{ __('Role') }}</flux:label>
                <flux:select wire:model="role">
                    <flux:select.option value="admin">{{ __('Admin') }}</flux:select.option>
                    <flux:select.option value="manager">{{ __('Manager') }}</flux:select.option>
                    <flux:select.option value="designer">{{ __('Designer') }}</flux:select.option>
                </flux:select>
                <flux:error name="role" />
            </flux:field>

            <div class="flex gap-2 justify-end mt-2">
                <flux:button type="button" variant="ghost" x-on:click="$flux.modal('user-form').close()">{{ __('Cancel') }}</flux:button>
                <flux:button type="submit" variant="primary">{{ __('Save') }}</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
