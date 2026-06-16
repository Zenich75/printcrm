<div>
    <div class="flex gap-2">
        <div class="flex-1">
            <flux:input
                wire:model.live.debounce.300ms="search"
                :placeholder="__('Search clients…')"
                icon="magnifying-glass"
            />
        </div>
        <flux:button
            type="button"
            variant="ghost"
            icon="plus"
            wire:click="$set('showCreate', true)"
        >
            {{ __('New Client') }}
        </flux:button>
    </div>

    @if (count($clients) > 0)
        <div class="mt-2 border border-zinc-200 dark:border-zinc-700 rounded-lg overflow-hidden max-h-48 overflow-y-auto">
            @foreach ($clients as $client)
                <button
                    type="button"
                    wire:click="selectClient({{ $client['id'] }})"
                    class="w-full text-left px-3 py-2 text-sm hover:bg-zinc-50 dark:hover:bg-zinc-800 flex items-center gap-2 {{ $selectedClientId === $client['id'] ? 'bg-blue-50 dark:bg-blue-900/20 font-medium' : '' }}"
                >
                    @if ($selectedClientId === $client['id'])
                        <flux:icon.check class="size-4 text-blue-600 shrink-0" />
                    @else
                        <span class="size-4 shrink-0"></span>
                    @endif
                    <span>{{ $client['name'] }}</span>
                    @if ($client['phone'])
                        <span class="text-zinc-400 text-xs">{{ $client['phone'] }}</span>
                    @endif
                    @if ($client['company'])
                        <span class="text-zinc-400 text-xs ml-auto">{{ $client['company'] }}</span>
                    @endif
                </button>
            @endforeach
        </div>
    @elseif ($search)
        <p class="mt-2 text-sm text-zinc-400">{{ __('No clients match ":search".', ['search' => $search]) }}</p>
    @endif

    @if ($selectedClientId)
        <p class="mt-1 text-sm text-green-600 dark:text-green-400">
            {{ __('Client selected (ID: :id)', ['id' => $selectedClientId]) }}
        </p>
    @endif

    <flux:modal wire:model="showCreate" class="md:w-96">
        <flux:heading size="lg" class="mb-6">{{ __('New Client') }}</flux:heading>

        <div class="flex flex-col gap-4">
            <flux:field>
                <flux:label>{{ __('Name') }}</flux:label>
                <flux:input wire:model="newName" :placeholder="__('Client name')" required />
                <flux:error name="newName" />
            </flux:field>

            <flux:field>
                <flux:label>{{ __('Phone') }}</flux:label>
                <flux:input wire:model="newPhone" :placeholder="__('+380…')" />
                <flux:error name="newPhone" />
            </flux:field>

            <div class="flex gap-2 justify-end mt-2">
                <flux:button type="button" variant="ghost" wire:click="$set('showCreate', false)">{{ __('Cancel') }}</flux:button>
                <flux:button type="button" variant="primary" wire:click="createClient">{{ __('Create') }}</flux:button>
            </div>
        </div>
    </flux:modal>
</div>
