<x-layouts::app :title="__('Server Error')">
    <div class="flex flex-col items-center justify-center py-24 text-center">
        <flux:heading size="xl" class="text-5xl font-bold text-zinc-300 dark:text-zinc-600">500</flux:heading>
        <flux:heading size="lg" class="mt-4">{{ __('Server Error') }}</flux:heading>
        <flux:text class="mt-2 text-zinc-500">{{ __('Something went wrong on our end. Please try again later.') }}</flux:text>
        <flux:button class="mt-6" href="{{ route('orders.index') }}" wire:navigate>{{ __('Go to Orders') }}</flux:button>
    </div>
</x-layouts::app>
