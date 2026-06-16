@php use App\Support\OrderStatusHelper; @endphp

<div>
    {{-- Filter bar --}}
    <div class="mb-4 space-y-3">
        {{-- Status pills --}}
        <div class="flex flex-wrap gap-2">
            @foreach (['', 'draft', 'new', 'inwork', 'toprint', 'tosend', 'sent'] as $status)
                <button
                    wire:click="$set('statusFilter', '{{ $status }}')"
                    @class([
                        'px-3 py-1 rounded-full text-sm font-medium border transition-colors',
                        'bg-zinc-800 text-white border-zinc-800 dark:bg-zinc-100 dark:text-zinc-900' => $statusFilter === $status,
                        'bg-transparent text-zinc-600 border-zinc-300 hover:border-zinc-500 dark:text-zinc-400 dark:border-zinc-600' => $statusFilter !== $status,
                    ])
                >
                    {{ $status === '' ? __('All') : OrderStatusHelper::label($status) }}
                </button>
            @endforeach
        </div>

        {{-- Row 2: filters --}}
        <div class="flex flex-wrap items-end gap-3">
            <flux:input
                wire:model.live.debounce.300ms="search"
                :placeholder="__('Search number or client…')"
                icon="magnifying-glass"
                class="w-56"
            />

            <flux:select wire:model.live="paymentStatusFilter" class="w-44">
                <flux:select.option value="">{{ __('All payments') }}</flux:select.option>
                <flux:select.option value="unpaid">{{ __('Unpaid') }}</flux:select.option>
                <flux:select.option value="partial">{{ __('Partial') }}</flux:select.option>
                <flux:select.option value="paid">{{ __('Paid') }}</flux:select.option>
                <flux:select.option value="overpaid">{{ __('Overpaid') }}</flux:select.option>
            </flux:select>

            @if ($scope !== 'assigned' && auth()->user()->role === 'admin' && $managers->isNotEmpty())
                <flux:select wire:model.live="managerFilter" class="w-44">
                    <flux:select.option value="">{{ __('All managers') }}</flux:select.option>
                    @foreach ($managers as $manager)
                        <flux:select.option :value="$manager->id">{{ $manager->name }}</flux:select.option>
                    @endforeach
                </flux:select>
            @endif

            <flux:input wire:model.live="deadlineFrom" type="date" :label="__('From')" class="w-36" />
            <flux:input wire:model.live="deadlineTo" type="date" :label="__('To')" class="w-36" />

            @if ($hasFilters)
                <flux:button wire:click="resetFilters" variant="ghost" size="sm">{{ __('Clear filters') }}</flux:button>
            @endif
        </div>
    </div>

    {{-- Table --}}
    <flux:table>
        <flux:table.columns>
            <flux:table.column>{{ __('Number') }}</flux:table.column>
            <flux:table.column>{{ __('Client') }}</flux:table.column>
            <flux:table.column>{{ __('Status') }}</flux:table.column>
            @if ($scope !== 'assigned')
                <flux:table.column>{{ __('Payment') }}</flux:table.column>
                <flux:table.column>{{ __('Total') }}</flux:table.column>
            @endif
            <flux:table.column>{{ __('Deadline') }}</flux:table.column>
            @if ($scope !== 'assigned')
                <flux:table.column>{{ __('Manager') }}</flux:table.column>
            @endif
            <flux:table.column>{{ __('Created') }}</flux:table.column>
            <flux:table.column></flux:table.column>
        </flux:table.columns>

        <flux:table.rows>
            @forelse ($orders as $order)
                @php
                    $isOverdue = $order->deadline && $order->deadline->isPast() && $order->status !== 'sent';
                @endphp
                <flux:table.row>
                    <flux:table.cell class="font-mono text-sm">{{ $order->number }}</flux:table.cell>
                    <flux:table.cell>{{ $order->client?->name ?? '—' }}</flux:table.cell>
                    <flux:table.cell>
                        <x-status-badge :status="$order->status" />
                    </flux:table.cell>
                    @if ($scope !== 'assigned')
                        <flux:table.cell>
                            <x-status-badge :status="$order->payment_status" type="payment" />
                        </flux:table.cell>
                        <flux:table.cell>
                            <x-money :kopecks="$order->effective_total" />
                        </flux:table.cell>
                    @endif
                    <flux:table.cell>
                        @if ($order->deadline)
                            <span @class(['text-red-600 font-medium dark:text-red-400' => $isOverdue])>
                                {{ $order->deadline->format('d.m.Y') }}
                            </span>
                        @else
                            <span class="text-zinc-400">—</span>
                        @endif
                    </flux:table.cell>
                    @if ($scope !== 'assigned')
                        <flux:table.cell>{{ $order->manager?->name ?? '—' }}</flux:table.cell>
                    @endif
                    <flux:table.cell class="text-zinc-500 text-sm">{{ $order->created_at->format('d.m.Y') }}</flux:table.cell>
                    <flux:table.cell>
                        <flux:button
                            href="{{ route('orders.edit', $order) }}"
                            icon="pencil-square"
                            variant="ghost"
                            size="sm"
                            wire:navigate
                        />
                    </flux:table.cell>
                </flux:table.row>
            @empty
                <flux:table.row>
                    <flux:table.cell colspan="9" class="text-center text-zinc-500 py-8">
                        {{ __('No orders found.') }}
                    </flux:table.cell>
                </flux:table.row>
            @endforelse
        </flux:table.rows>
    </flux:table>

    <div class="mt-4">
        {{ $orders->links() }}
    </div>
</div>
