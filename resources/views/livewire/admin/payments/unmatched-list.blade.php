<div class="space-y-4">
    <flux:table :paginate="$transactions">
        <flux:table.columns>
            <flux:table.column>{{ __('Date') }}</flux:table.column>
            <flux:table.column>{{ __('Amount') }}</flux:table.column>
            <flux:table.column>{{ __('Description') }}</flux:table.column>
            <flux:table.column></flux:table.column>
        </flux:table.columns>
        <flux:table.rows>
            @forelse ($transactions as $tx)
                <flux:table.row :key="$tx->id">
                    <flux:table.cell class="text-sm">
                        {{ $tx->transaction_date?->format('d.m.Y') }}
                    </flux:table.cell>
                    <flux:table.cell class="font-mono">
                        {{ \App\Support\Money::format($tx->getRawOriginal('amount')) }} ₴
                    </flux:table.cell>
                    <flux:table.cell class="text-sm text-zinc-500 max-w-sm truncate">
                        {{ $tx->description }}
                    </flux:table.cell>
                    <flux:table.cell align="end">
                        <div class="flex items-center gap-2 justify-end">
                            <flux:modal.trigger :name="'match-'.$tx->id">
                                <flux:button size="sm" variant="primary">{{ __('Match') }}</flux:button>
                            </flux:modal.trigger>

                            <flux:button
                                size="sm"
                                variant="ghost"
                                wire:click="ignoreTransaction({{ $tx->id }})"
                                wire:confirm="{{ __('Ignore this transaction?') }}"
                            >{{ __('Ignore') }}</flux:button>
                        </div>

                        {{-- Match modal per transaction --}}
                        <flux:modal :name="'match-'.$tx->id" class="w-96">
                            <div class="space-y-4">
                                <flux:heading>{{ __('Match Transaction') }}</flux:heading>
                                <flux:text size="sm" class="text-zinc-500">{{ Str::limit($tx->description, 80) }}</flux:text>
                                <flux:text size="sm" class="font-mono font-medium">
                                    {{ \App\Support\Money::format($tx->getRawOriginal('amount')) }} ₴
                                </flux:text>

                                <flux:field>
                                    <flux:label>{{ __('Search order') }}</flux:label>
                                    <flux:input wire:model.live.debounce.300ms="orderSearch" placeholder="ORD-2026-…" />
                                </flux:field>

                                <div class="divide-y divide-zinc-100 dark:divide-zinc-700 max-h-48 overflow-y-auto rounded border border-zinc-200 dark:border-zinc-700">
                                    @forelse ($orders as $order)
                                        <button
                                            type="button"
                                            wire:click="matchTransaction({{ $tx->id }}, {{ $order->id }})"
                                            class="w-full text-left px-3 py-2 text-sm hover:bg-zinc-50 dark:hover:bg-zinc-800 flex justify-between"
                                        >
                                            <span>{{ $order->number }}</span>
                                            <span class="text-zinc-400 text-xs">{{ $order->client?->name }}</span>
                                        </button>
                                    @empty
                                        <p class="px-3 py-4 text-sm text-zinc-400 text-center">{{ __('No orders found.') }}</p>
                                    @endforelse
                                </div>

                                <div class="flex justify-end">
                                    <flux:modal.close>
                                        <flux:button variant="ghost">{{ __('Cancel') }}</flux:button>
                                    </flux:modal.close>
                                </div>
                            </div>
                        </flux:modal>
                    </flux:table.cell>
                </flux:table.row>
            @empty
                <flux:table.row>
                    <flux:table.cell colspan="4" class="text-center text-zinc-400 py-8">
                        {{ __('No unmatched transactions.') }}
                    </flux:table.cell>
                </flux:table.row>
            @endforelse
        </flux:table.rows>
    </flux:table>
</div>
