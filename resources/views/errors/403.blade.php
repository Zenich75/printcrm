<x-layouts::app :title="__('Access Denied')">
    <div class="flex flex-col items-center justify-center py-24 text-center">
        <flux:heading size="xl" class="text-5xl font-bold text-zinc-300 dark:text-zinc-600">403</flux:heading>
        <flux:heading size="lg" class="mt-4">{{ __('Access Denied') }}</flux:heading>
        <flux:text class="mt-2 text-zinc-500">{{ __('You do not have permission to access this page.') }}</flux:text>
        <flux:button class="mt-6" href="{{ route('orders.index') }}" wire:navigate>{{ __('Go to Orders') }}</flux:button>
    </div>
</x-layouts::app>
