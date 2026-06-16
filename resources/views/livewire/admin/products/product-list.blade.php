<div>
    <div class="flex items-center justify-between mb-6">
        <flux:heading size="xl">{{ __('Products') }}</flux:heading>
        <flux:button variant="primary" wire:click="openForm()" icon="plus">{{ __('New Product') }}</flux:button>
    </div>

    <div class="mb-4">
        <flux:input wire:model.live.debounce.300ms="search" :placeholder="__('Search by name or SKU…')" icon="magnifying-glass" />
    </div>

    <flux:table :paginate="$products">
        <flux:table.columns>
            <flux:table.column>{{ __('Name') }}</flux:table.column>
            <flux:table.column>{{ __('SKU') }}</flux:table.column>
            <flux:table.column align="end">{{ __('Price') }}</flux:table.column>
            <flux:table.column align="end">{{ __('Markup') }}</flux:table.column>
            <flux:table.column>{{ __('Status') }}</flux:table.column>
            <flux:table.column></flux:table.column>
        </flux:table.columns>
        <flux:table.rows>
            @forelse ($products as $product)
                <flux:table.row :key="$product->id" class="{{ $product->archived_at ? 'opacity-50' : '' }}">
                    <flux:table.cell class="{{ $product->archived_at ? 'line-through' : '' }}">
                        {{ $product->name }}
                    </flux:table.cell>
                    <flux:table.cell class="text-zinc-500 text-sm">{{ $product->sku ?? '—' }}</flux:table.cell>
                    <flux:table.cell align="end">{{ number_format($product->getRawOriginal('price') / 100, 2) }} ₴</flux:table.cell>
                    <flux:table.cell align="end" class="text-zinc-500 text-sm">
                        @if ($product->getRawOriginal('fixed_markup') > 0)
                            +{{ number_format($product->getRawOriginal('fixed_markup') / 100, 2) }} ₴
                        @else
                            —
                        @endif
                    </flux:table.cell>
                    <flux:table.cell>
                        @if ($product->archived_at)
                            <flux:badge color="zinc" size="sm">{{ __('Archived') }}</flux:badge>
                        @else
                            <flux:badge color="green" size="sm">{{ __('Active') }}</flux:badge>
                        @endif
                    </flux:table.cell>
                    <flux:table.cell align="end">
                        <div class="flex items-center gap-2 justify-end">
                            @if ($product->archived_at)
                                <flux:button size="sm" variant="ghost" wire:click="restore({{ $product->id }})" wire:confirm="{{ __('Restore :name?', ['name' => $product->name]) }}">{{ __('Restore') }}</flux:button>
                            @else
                                <flux:button size="sm" variant="ghost" wire:click="openForm({{ $product->id }})" icon="pencil-square"></flux:button>
                                <flux:button size="sm" variant="ghost" wire:click="archive({{ $product->id }})" wire:confirm="{{ __('Archive :name?', ['name' => $product->name]) }}">{{ __('Archive') }}</flux:button>
                            @endif
                        </div>
                    </flux:table.cell>
                </flux:table.row>
            @empty
                <flux:table.row>
                    <flux:table.cell colspan="6" class="text-center text-zinc-400 py-8">{{ __('No products found.') }}</flux:table.cell>
                </flux:table.row>
            @endforelse
        </flux:table.rows>
    </flux:table>
</div>
