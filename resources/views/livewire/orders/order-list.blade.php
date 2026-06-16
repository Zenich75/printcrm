<x-layouts::app :title="__('Orders')">
    <div class="flex items-center justify-between mb-6">
        <flux:heading size="xl">{{ __('Orders') }}</flux:heading>
        @can('create', App\Models\Order::class)
            <flux:button variant="primary" href="{{ route('orders.create') }}" icon="plus" wire:navigate>{{ __('New Order') }}</flux:button>
        @endcan
    </div>

    <livewire:orders.order-list :scope="$scope ?? 'all'" />
</x-layouts::app>
