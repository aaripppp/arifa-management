@props([
    'label' => null,
    'error' => null,
    'required' => false,
    'value' => 0,
    'name' => null,
    'wireModel' => null,
    'allowNegative' => false,
])

<div x-data="moneyInput(@js((string) $value), @js($wireModel), @js($allowNegative))">
    @if ($label)
        <x-ui.label :for="$attributes->get('id', $name)" :required="$required">{{ $label }}</x-ui.label>
    @endif
    <div class="relative">
        <span class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-sm font-medium text-slate-500">Rp</span>
        <input
            type="text"
            inputmode="numeric"
            x-model="displayValue"
            x-on:input="update($event.target.value)"
            {{ $attributes->except(['value', 'wire:model', 'allow-negative'])->merge(['class' => 'block w-full rounded-lg border border-stone-300 bg-white py-2.5 pl-10 pr-3.5 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-emerald-600 focus:ring-4 focus:ring-emerald-600/10']) }}
        >
        <input type="hidden" x-ref="raw" value="{{ $value }}" @if ($name) name="{{ $name }}" @endif @if ($wireModel) wire:model.number="{{ $wireModel }}" @endif>
    </div>
    @if ($error)
        <x-ui.error :for="$error" />
    @endif
</div>
