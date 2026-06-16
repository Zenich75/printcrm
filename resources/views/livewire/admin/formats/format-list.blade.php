<div>
    <div class="flex items-center justify-between mb-6">
        <flux:heading size="xl">{{ __('Formats') }}</flux:heading>
        <flux:button variant="primary" wire:click="openForm()" icon="plus">{{ __('New Format') }}</flux:button>
    </div>

    <div class="mb-4">
        <flux:input wire:model.live.debounce.300ms="search" :placeholder="__('Search by name…')" icon="magnifying-glass" />
    </div>

    <flux:table :paginate="$formats">
        <flux:table.columns>
            <flux:table.column>{{ __('Name') }}</flux:table.column>
            <flux:table.column align="end">{{ __('Width (mm)') }}</flux:table.column>
            <flux:table.column align="end">{{ __('Height (mm)') }}</flux:table.column>
            <flux:table.column align="end">{{ __('Units/SRA3') }}</flux:table.column>
            <flux:table.column>{{ __('Status') }}</flux:table.column>
            <flux:table.column></flux:table.column>
        </flux:table.columns>
        <flux:table.rows>
            @forelse ($formats as $format)
                <flux:table.row :key="$format->id" class="{{ $format->archived_at ? 'opacity-50' : '' }}">
                    <flux:table.cell class="{{ $format->archived_at ? 'line-through' : '' }}">{{ $format->name }}</flux:table.cell>
                    <flux:table.cell align="end">{{ $format->width_mm }}</flux:table.cell>
                    <flux:table.cell align="end">{{ $format->height_mm }}</flux:table.cell>
                    <flux:table.cell align="end">{{ $format->units_per_sra3_sheet }}</flux:table.cell>
                    <flux:table.cell>
                        @if ($format->archived_at)
                            <flux:badge color="zinc" size="sm">{{ __('Archived') }}</flux:badge>
                        @else
                            <flux:badge color="green" size="sm">{{ __('Active') }}</flux:badge>
                        @endif
                    </flux:table.cell>
                    <flux:table.cell align="end">
                        <div class="flex items-center gap-2 justify-end">
                            @if ($format->archived_at)
                                <flux:button size="sm" variant="ghost" wire:click="restore({{ $format->id }})" wire:confirm="{{ __('Restore :name?', ['name' => $format->name]) }}">{{ __('Restore') }}</flux:button>
                            @else
                                <flux:button size="sm" variant="ghost" wire:click="openForm({{ $format->id }})" icon="pencil-square"></flux:button>
                                <flux:button size="sm" variant="ghost" wire:click="archive({{ $format->id }})" wire:confirm="{{ __('Archive :name?', ['name' => $format->name]) }}">{{ __('Archive') }}</flux:button>
                            @endif
                        </div>
                    </flux:table.cell>
                </flux:table.row>
            @empty
                <flux:table.row>
                    <flux:table.cell colspan="6" class="text-center text-zinc-400 py-8">{{ __('No formats found.') }}</flux:table.cell>
                </flux:table.row>
            @endforelse
        </flux:table.rows>
    </flux:table>
</div>
