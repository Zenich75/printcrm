<x-layouts::app :title="__('New Order')">
    <div class="flex items-center justify-between mb-6">
        <flux:heading size="xl">{{ __('New Order') }}</flux:heading>
        <flux:button variant="ghost" href="{{ route('orders.index') }}" wire:navigate>{{ __('Back') }}</flux:button>
    </div>

    <livewire:orders.order-create />
</x-layouts::app>
