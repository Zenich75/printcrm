<div class="flex flex-col gap-6">
    <x-auth-header
        :title="__('Welcome!')"
        :description="__('Please set a permanent password before continuing.')"
    />

    @if (session('warning'))
        <flux:callout variant="warning" icon="exclamation-triangle">
            {{ session('warning') }}
        </flux:callout>
    @endif

    <form wire:submit="save" class="flex flex-col gap-6">
        <flux:input
            wire:model="newPassword"
            type="password"
            :label="__('New password')"
            :placeholder="__('Min. 8 characters')"
            viewable
            required
        />

        <flux:input
            wire:model="newPasswordConfirmation"
            type="password"
            :label="__('Confirm new password')"
            :placeholder="__('Repeat password')"
            viewable
            required
        />

        <flux:error name="newPassword" />

        <flux:button variant="primary" type="submit" class="w-full">
            {{ __('Set Password') }}
        </flux:button>
    </form>
</div>
