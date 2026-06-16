<div class="space-y-6">
    {{-- Order header --}}
    <flux:card>
        <div class="flex items-start justify-between">
            <div class="space-y-1">
                <div class="flex items-center gap-3">
                    <flux:heading size="lg">{{ $order->number }}</flux:heading>
                    <x-status-badge :status="$order->status" />
                </div>
                <div class="text-sm text-zinc-500 space-x-4">
                    @if ($order->client)
                        <span>{{ __('Client:') }} <strong class="text-zinc-700 dark:text-zinc-200">{{ $order->client->name }}</strong></span>
                    @endif
                    @if ($order->deadline)
                        <span>{{ __('Deadline:') }}
                            <strong @class([
                                'text-red-600 dark:text-red-400' => $order->deadline->isPast() && $order->status !== 'sent',
                                'text-zinc-700 dark:text-zinc-200' => !($order->deadline->isPast() && $order->status !== 'sent'),
                            ])>{{ $order->deadline->format('d.m.Y') }}</strong>
                        </span>
                    @endif
                </div>
                @if ($order->client_description)
                    <p class="text-sm text-zinc-600 dark:text-zinc-300 mt-2">{{ $order->client_description }}</p>
                @endif
            </div>

            @if ($order->status === 'inwork')
                <flux:button
                    variant="primary"
                    icon="check"
                    wire:click="advanceToprint"
                    wire:confirm="{{ __('Mark all your items as ready for print?') }}"
                >
                    {{ __('Ready for Print') }}
                </flux:button>
            @endif
        </div>
    </flux:card>

    {{-- Assigned items --}}
    <flux:card>
        <flux:heading size="sm" class="mb-4">{{ __('Your Items') }}</flux:heading>

        @forelse ($assignedItems as $item)
            <div class="border border-zinc-200 dark:border-zinc-700 rounded-lg p-4 mb-4 space-y-3">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <span class="font-medium">{{ $item->name_snapshot }}</span>
                        <flux:badge color="orange" size="sm">{{ __('Custom') }}</flux:badge>
                        <span class="text-sm text-zinc-500">{{ __('Qty:') }} {{ number_format($item->quantity) }}</span>
                    </div>
                </div>

                @if ($item->customItemDetail?->designer)
                    <p class="text-xs text-zinc-400">
                        {{ __('Designer:') }} {{ $item->customItemDetail->designer->name }}
                    </p>
                @endif

                {{-- Design files --}}
                <div class="border-t pt-3">
                    <livewire:orders.items.file-uploader
                        :item="$item"
                        :key="'files-'.$item->id"
                    />
                </div>
            </div>
        @empty
            <p class="text-sm text-zinc-400">{{ __('No items assigned to you.') }}</p>
        @endforelse
    </flux:card>
</div>
