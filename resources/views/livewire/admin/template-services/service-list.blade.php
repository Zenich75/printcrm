<div>
    <div class="flex items-center justify-between mb-6">
        <flux:heading size="xl">{{ __('Template Services') }}</flux:heading>
        <flux:button variant="primary" wire:click="openForm()" icon="plus">{{ __('New Service') }}</flux:button>
    </div>

    <div class="mb-4">
        <flux:input wire:model.live.debounce.300ms="search" :placeholder="__('Search by name…')" icon="magnifying-glass" />
    </div>

    <flux:table :paginate="$services">
        <flux:table.columns>
            <flux:table.column>{{ __('Name') }}</flux:table.column>
            <flux:table.column align="end">{{ __('Price') }}</flux:table.column>
            <flux:table.column>{{ __('Status') }}</flux:table.column>
            <flux:table.column></flux:table.column>
        </flux:table.columns>
        <flux:table.rows>
            @forelse ($services as $service)
                <flux:table.row :key="$service->id" class="{{ $service->archived_at ? 'opacity-50' : '' }}">
                    <flux:table.cell class="{{ $service->archived_at ? 'line-through' : '' }}">{{ $service->name }}</flux:table.cell>
                    <flux:table.cell align="end">{{ number_format($service->getRawOriginal('price') / 100, 2) }} ₴</flux:table.cell>
                    <flux:table.cell>
                        @if ($service->archived_at)
                            <flux:badge color="zinc" size="sm">{{ __('Archived') }}</flux:badge>
                        @else
                            <flux:badge color="green" size="sm">{{ __('Active') }}</flux:badge>
                        @endif
                    </flux:table.cell>
                    <flux:table.cell align="end">
                        <div class="flex items-center gap-2 justify-end">
                            @if ($service->archived_at)
                                <flux:button size="sm" variant="ghost" wire:click="restore({{ $service->id }})" wire:confirm="{{ __('Restore :name?', ['name' => $service->name]) }}">{{ __('Restore') }}</flux:button>
                            @else
                                <flux:button size="sm" variant="ghost" wire:click="openForm({{ $service->id }})" icon="pencil-square"></flux:button>
                                <flux:button size="sm" variant="ghost" wire:click="archive({{ $service->id }})" wire:confirm="{{ __('Archive :name?', ['name' => $service->name]) }}">{{ __('Archive') }}</flux:button>
                            @endif
                        </div>
                    </flux:table.cell>
                </flux:table.row>
            @empty
                <flux:table.row>
                    <flux:table.cell colspan="4" class="text-center text-zinc-400 py-8">{{ __('No template services found.') }}</flux:table.cell>
                </flux:table.row>
            @endforelse
        </flux:table.rows>
    </flux:table>
</div>
