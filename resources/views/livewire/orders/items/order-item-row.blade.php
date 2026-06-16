<div wire:key="item-{{ $item->id }}" class="contents">
    <flux:table.row>
        <flux:table.cell class="text-sm font-medium">
            {{ $item->name_snapshot }}
            @if ($item->is_archived_snapshot)
                <flux:badge color="zinc" size="sm" class="ml-1">{{ __('Archived') }}</flux:badge>
            @endif
        </flux:table.cell>

        <flux:table.cell>
            @switch($item->type)
                @case('product')
                    <flux:badge color="blue" size="sm">{{ __('Product') }}</flux:badge>
                    @break
                @case('template_service')
                    <flux:badge color="violet" size="sm">{{ __('Template') }}</flux:badge>
                    @break
                @case('custom')
                    <flux:badge color="orange" size="sm">{{ __('Custom') }}</flux:badge>
                    @break
                @default
                    <flux:badge color="zinc" size="sm">{{ $item->type }}</flux:badge>
            @endswitch
        </flux:table.cell>

        <flux:table.cell>
            @if ($editing)
                <div x-data="{ qty: {{ $item->quantity }} }" class="flex items-center gap-2">
                    <flux:input
                        x-model="qty"
                        type="number"
                        min="1"
                        class="w-20"
                        @keyup.enter="$wire.updateQuantity(qty)"
                        @keyup.escape="$wire.toggleEdit()"
                    />
                    <flux:button size="sm" variant="primary" x-on:click="$wire.updateQuantity(qty)" icon="check" />
                    <flux:button size="sm" variant="ghost" wire:click="toggleEdit" icon="x-mark" />
                </div>
            @else
                <span>{{ number_format($item->quantity) }}</span>
                @can('update', $item)
                    @if ($item->type === 'custom')
                        <flux:button
                            size="sm"
                            variant="ghost"
                            icon="pencil"
                            wire:click="toggleEdit"
                            class="ml-1"
                        />
                    @endif
                @endcan
            @endif
        </flux:table.cell>

        <flux:table.cell class="font-mono text-sm">
            <x-money :kopecks="$item->effective_price" />
        </flux:table.cell>

        <flux:table.cell class="text-right">
            @can('delete', $item)
                <flux:button
                    size="sm"
                    variant="ghost"
                    icon="trash"
                    wire:click="delete"
                    wire:confirm="{{ __('Delete this item?') }}"
                />
            @endcan
        </flux:table.cell>
    </flux:table.row>

    {{-- File uploader sub-row for custom items --}}
    @if ($item->type === 'custom')
        <flux:table.row>
            <flux:table.cell colspan="5" class="bg-zinc-50 dark:bg-zinc-900/50 py-3 px-4">
                <livewire:orders.items.file-uploader
                    :item="$item"
                    :key="'files-'.$item->id"
                />
            </flux:table.cell>
        </flux:table.row>
    @endif
</div>
