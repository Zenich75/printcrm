<x-layouts::app :title="__('Profile')">
    <div class="mb-6">
        <flux:heading size="xl">{{ __('My Profile') }}</flux:heading>
        <flux:text class="text-zinc-500 mt-1">{{ __('Update your name, email, and password.') }}</flux:text>
    </div>

    <livewire:profile.edit-profile />
</x-layouts::app>
