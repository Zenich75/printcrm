<x-layouts::app :title="__('Payroll Report')">
    <div class="flex items-center justify-between mb-6">
        <flux:heading size="xl">{{ __('Payroll Report') }}</flux:heading>
        <a href="{{ route('admin.payroll.export', request()->only(['designer_id','period'])) }}">
            <flux:button variant="ghost" icon="arrow-down-tray">{{ __('Export CSV') }}</flux:button>
        </a>
    </div>

    <livewire:payroll.payroll-report />
</x-layouts::app>
