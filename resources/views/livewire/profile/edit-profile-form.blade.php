<div class="max-w-xl space-y-8">
    {{-- Profile info --}}
    <flux:card class="space-y-4">
        <flux:heading size="sm">{{ __('Profile Information') }}</flux:heading>

        <flux:field>
            <flux:label>{{ __('Name') }}</flux:label>
            <flux:input wire:model="name" />
            <flux:error name="name" />
        </flux:field>

        <flux:field>
            <flux:label>{{ __('Email') }}</flux:label>
            <flux:input type="email" wire:model="email" />
            <flux:error name="email" />
        </flux:field>

        <flux:field>
            <flux:label>{{ __('Phone') }}</flux:label>
            <flux:input type="tel" wire:model="phone" :placeholder="__('+380…')" />
            <flux:error name="phone" />
        </flux:field>

        <flux:button
            type="button"
            variant="primary"
            wire:click="updateProfile"
            wire:loading.attr="disabled"
        >
            <span wire:loading.remove wire:target="updateProfile">{{ __('Save Changes') }}</span>
            <span wire:loading wire:target="updateProfile">{{ __('Saving…') }}</span>
        </flux:button>
    </flux:card>

    {{-- Password change --}}
    <flux:card class="space-y-4">
        <flux:heading size="sm">{{ __('Change Password') }}</flux:heading>

        <flux:field>
            <flux:label>{{ __('Current Password') }}</flux:label>
            <flux:input type="password" wire:model="currentPassword" />
            <flux:error name="currentPassword" />
        </flux:field>

        <flux:field>
            <flux:label>{{ __('New Password') }}</flux:label>
            <flux:input type="password" wire:model="newPassword" />
            <flux:error name="newPassword" />
        </flux:field>

        <flux:field>
            <flux:label>{{ __('Confirm New Password') }}</flux:label>
            <flux:input type="password" wire:model="newPasswordConfirmation" />
            <flux:error name="newPasswordConfirmation" />
        </flux:field>

        <flux:button
            type="button"
            variant="primary"
            wire:click="updatePassword"
            wire:loading.attr="disabled"
        >
            <span wire:loading.remove wire:target="updatePassword">{{ __('Update Password') }}</span>
            <span wire:loading wire:target="updatePassword">{{ __('Updating…') }}</span>
        </flux:button>
    </flux:card>
</div>
