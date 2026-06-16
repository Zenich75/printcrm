<div>
    <div class="flex items-center justify-between mb-6">
        <flux:heading size="xl">{{ __('Papers') }}</flux:heading>
        <flux:button variant="primary" wire:click="openForm()" icon="plus">{{ __('New Paper') }}</flux:button>
    </div>

    <div class="mb-4">
        <flux:input wire:model.live.debounce.300ms="search" :placeholder="__('Search by name…')" icon="magnifying-glass" />
    </div>

    <flux:table :paginate="$papers">
        <flux:table.columns>
            <flux:table.column>{{ __('Name') }}</flux:table.column>
            <flux:table.column>{{ __('Weight') }}</flux:table.column>
            <flux:table.column align="end">{{ __('Price/Sheet') }}</flux:table.column>
            <flux:table.column align="end">{{ __('Delivery') }}</flux:table.column>
            <flux:table.column>{{ __('Status') }}</flux:table.column>
            <flux:table.column></flux:table.column>
        </flux:table.columns>
        <flux:table.rows>
            @forelse ($papers as $paper)
                <flux:table.row :key="$paper->id" class="{{ $paper->archived_at ? 'opacity-50' : '' }}">
                    <flux:table.cell class="{{ $paper->archived_at ? 'line-through' : '' }}">{{ $paper->name }}</flux:table.cell>
                    <flux:table.cell class="text-zinc-500 text-sm">{{ $paper->weight_gsm ?? '—' }}</flux:table.cell>
                    <flux:table.cell align="end">{{ number_format($paper->getRawOriginal('price_per_sheet') / 100, 2) }} ₴</flux:table.cell>
                    <flux:table.cell align="end">{{ number_format($paper->getRawOriginal('delivery_cost') / 100, 2) }} ₴</flux:table.cell>
                    <flux:table.cell>
                        @if ($paper->archived_at)
                            <flux:badge color="zinc" size="sm">{{ __('Archived') }}</flux:badge>
                        @else
                            <flux:badge color="green" size="sm">{{ __('Active') }}</flux:badge>
                        @endif
                    </flux:table.cell>
                    <flux:table.cell align="end">
                        <div class="flex items-center gap-2 justify-end">
                            @if ($paper->archived_at)
                                <flux:button size="sm" variant="ghost" wire:click="restore({{ $paper->id }})" wire:confirm="{{ __('Restore :name?', ['name' => $paper->name]) }}">{{ __('Restore') }}</flux:button>
                            @else
                                <flux:button size="sm" variant="ghost" wire:click="openForm({{ $paper->id }})" icon="pencil-square"></flux:button>
                                <flux:button size="sm" variant="ghost" wire:click="archive({{ $paper->id }})" wire:confirm="{{ __('Archive :name?', ['name' => $paper->name]) }}">{{ __('Archive') }}</flux:button>
                            @endif
                        </div>
                    </flux:table.cell>
                </flux:table.row>
            @empty
                <flux:table.row>
                    <flux:table.cell colspan="6" class="text-center text-zinc-400 py-8">{{ __('No papers found.') }}</flux:table.cell>
                </flux:table.row>
            @endforelse
        </flux:table.rows>
    </flux:table>
</div>
