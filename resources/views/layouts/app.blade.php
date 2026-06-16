<x-layouts::app.sidebar :title="$title ?? null">
    <flux:main>
        @if (session('success'))
            <flux:callout variant="success" icon="check-circle" :heading="session('success')" class="mb-4" />
        @endif

        @if (session('error'))
            <flux:callout variant="danger" icon="x-circle" :heading="session('error')" class="mb-4" />
        @endif

        @if (session('warning'))
            <flux:callout variant="warning" icon="exclamation-circle" :heading="session('warning')" class="mb-4" />
        @endif

        {{ $slot }}
    </flux:main>
</x-layouts::app.sidebar>
