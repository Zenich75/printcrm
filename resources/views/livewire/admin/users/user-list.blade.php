<div>
    <div class="flex items-center justify-between mb-6">
        <flux:heading size="xl">{{ __('Users') }}</flux:heading>
        <flux:button variant="primary" wire:click="openForm()" icon="plus">{{ __('New User') }}</flux:button>
    </div>

    <div class="mb-4">
        <flux:input wire:model.live.debounce.300ms="search" :placeholder="__('Search by name or email…')" icon="magnifying-glass" />
    </div>

    <flux:table :paginate="$users">
        <flux:table.columns>
            <flux:table.column>{{ __('Name') }}</flux:table.column>
            <flux:table.column>{{ __('Email') }}</flux:table.column>
            <flux:table.column>{{ __('Phone') }}</flux:table.column>
            <flux:table.column>{{ __('Role') }}</flux:table.column>
            <flux:table.column>{{ __('Status') }}</flux:table.column>
            <flux:table.column></flux:table.column>
        </flux:table.columns>
        <flux:table.rows>
            @forelse ($users as $user)
                <flux:table.row :key="$user->id" class="{{ $user->deleted_at ? 'opacity-50' : '' }}">
                    <flux:table.cell>{{ $user->name }}</flux:table.cell>
                    <flux:table.cell class="text-zinc-500 text-sm">{{ $user->email }}</flux:table.cell>
                    <flux:table.cell class="text-zinc-500 text-sm">{{ $user->phone ?? '—' }}</flux:table.cell>
                    <flux:table.cell>
                        <flux:badge size="sm" color="{{ $user->role === 'admin' ? 'red' : ($user->role === 'manager' ? 'blue' : 'violet') }}">
                            {{ __(ucfirst($user->role)) }}
                        </flux:badge>
                    </flux:table.cell>
                    <flux:table.cell>
                        @if ($user->deleted_at)
                            <flux:badge color="zinc" size="sm">{{ __('Deleted') }}</flux:badge>
                        @else
                            <flux:badge color="green" size="sm">{{ __('Active') }}</flux:badge>
                        @endif
                    </flux:table.cell>
                    <flux:table.cell align="end">
                        <div class="flex items-center justify-end gap-1">
                            @if ($user->deleted_at)
                                <flux:button
                                    size="sm"
                                    variant="ghost"
                                    icon="arrow-path"
                                    x-data
                                    x-on:click="if (confirm('{{ addslashes(__('Restore user :name?', ['name' => $user->name])) }}')) $wire.restoreUser({{ $user->id }})"
                                ></flux:button>
                            @else
                                <flux:button size="sm" variant="ghost" wire:click="openForm({{ $user->id }})" icon="pencil-square"></flux:button>
                                <flux:button
                                    size="sm"
                                    variant="danger"
                                    icon="trash"
                                    x-data
                                    x-on:click="if (confirm('{{ addslashes(__('Delete user :name? This can be undone.', ['name' => $user->name])) }}')) $wire.deleteUser({{ $user->id }})"
                                ></flux:button>
                            @endif
                        </div>
                    </flux:table.cell>
                </flux:table.row>
            @empty
                <flux:table.row>
                    <flux:table.cell colspan="6" class="text-center text-zinc-400 py-8">{{ __('No users found.') }}</flux:table.cell>
                </flux:table.row>
            @endforelse
        </flux:table.rows>
    </flux:table>
</div>
