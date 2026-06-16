<x-layouts::app :title="__('Unmatched Transactions')">
    <div class="flex items-center justify-between mb-6">
        <flux:heading size="xl">{{ __('Unmatched Bank Transactions') }}</flux:heading>
    </div>

    <livewire:admin.payments.unmatched-list />
</x-layouts::app>
