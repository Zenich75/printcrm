<div>
    <div class="flex items-center justify-between mb-6">
        <flux:heading size="xl">{{ __('Clients') }}</flux:heading>
        <flux:button variant="primary" wire:click="openForm()" icon="plus">{{ __('New Client') }}</flux:button>
    </div>

    <div class="mb-4">
        <flux:input wire:model.live.debounce.300ms="search" :placeholder="__('Search by name, phone, email…')" icon="magnifying-glass" />
    </div>

    <flux:table :paginate="$clients">
        <flux:table.columns>
            <flux:table.column>{{ __('Name') }}</flux:table.column>
            <flux:table.column>{{ __('Company') }}</flux:table.column>
            <flux:table.column>{{ __('Phone') }}</flux:table.column>
            <flux:table.column>{{ __('Email') }}</flux:table.column>
            <flux:table.column align="end">{{ __('Orders') }}</flux:table.column>
            <flux:table.column></flux:table.column>
        </flux:table.columns>
        <flux:table.rows>
            @forelse ($clients as $client)
                <flux:table.row :key="$client->id">
                    <flux:table.cell class="font-medium">{{ $client->name }}</flux:table.cell>
                    <flux:table.cell class="text-zinc-500 text-sm">{{ $client->company ?? '—' }}</flux:table.cell>
                    <flux:table.cell class="text-zinc-500 text-sm">{{ $client->phone ?? '—' }}</flux:table.cell>
                    <flux:table.cell class="text-zinc-500 text-sm">{{ $client->email ?? '—' }}</flux:table.cell>
                    <flux:table.cell align="end">
                        @if ($client->orders_count > 0)
                            <flux:badge size="sm" color="blue">{{ $client->orders_count }}</flux:badge>
                        @else
                            <span class="text-zinc-400 text-sm">0</span>
                        @endif
                    </flux:table.cell>
                    <flux:table.cell align="end">
                        <div class="flex items-center justify-end gap-1">
                            <flux:button size="sm" variant="ghost" wire:click="openForm({{ $client->id }})" icon="pencil-square"></flux:button>
                            @if ($client->orders_count === 0)
                                <flux:button
                                    size="sm"
                                    variant="danger"
                                    icon="trash"
                                    wire:click="delete({{ $client->id }})"
                                    wire:confirm="{{ __('Delete :name?', ['name' => $client->name]) }}"
                                ></flux:button>
                            @endif
                        </div>
                    </flux:table.cell>
                </flux:table.row>
            @empty
                <flux:table.row>
                    <flux:table.cell colspan="6" class="text-center text-zinc-400 py-8">{{ __('No clients found.') }}</flux:table.cell>
                </flux:table.row>
            @endforelse
        </flux:table.rows>
    </flux:table>
</div>
