<x-layouts::app :title="__('Send Preparation')">
    <div class="flex items-center justify-between mb-6">
        <flux:heading size="xl">{{ __('Send Preparation') }}</flux:heading>
    </div>

    <livewire:send-preparation.send-preparation-list />
</x-layouts::app>
