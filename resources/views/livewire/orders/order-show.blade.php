<x-layouts::app :title="__('Order :number', ['number' => $order->number])">
    <div class="flex items-center justify-between mb-6">
        <flux:heading size="xl">{{ __('Order :number', ['number' => $order->number]) }}</flux:heading>
        <flux:button variant="ghost" href="{{ route('orders.my') }}" wire:navigate>{{ __('My Orders') }}</flux:button>
    </div>

    <livewire:orders.order-show :order="$order" />
</x-layouts::app>
