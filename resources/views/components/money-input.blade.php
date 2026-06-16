@props(['label' => '', 'error' => ''])

@php
    $model = $attributes->wire('model');
    $prop  = (string) $model->value();
@endphp

<div
    x-data="{
        kopecks: $wire.entangle('{{ $prop }}'),
        get uah() {
            return this.kopecks !== null && this.kopecks !== '' ? (this.kopecks / 100).toFixed(2) : '';
        },
        set uah(v) {
            const normalized = String(v).replace(',', '.');
            const parsed = parseFloat(normalized);
            this.kopecks = !isNaN(parsed) ? Math.round(parsed * 100) : null;
        }
    }"
>
    <flux:field>
        @if ($label)
            <flux:label>{{ $label }}</flux:label>
        @endif
        <flux:input.group>
            <flux:input x-model="uah" type="text" inputmode="decimal" placeholder="0,00" />
            <flux:input.group.suffix>₴</flux:input.group.suffix>
        </flux:input.group>
        @if ($error)
            <flux:error name="{{ $error }}" />
        @elseif ($prop)
            <flux:error name="{{ $prop }}" />
        @endif
    </flux:field>
</div>
