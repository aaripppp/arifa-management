@props(['label' => null, 'error' => null, 'required' => false, 'compact' => false])

<div>
    @if ($label)
        <x-ui.label :for="$attributes->get('id', $attributes->get('name'))" :required="$required">{{ $label }}</x-ui.label>
    @endif
    <div class="relative">
        <select {{ $attributes->merge(['class' => $compact
            ? 'block h-8 w-full appearance-none rounded-lg border border-stone-300 bg-white py-1.5 pl-2.5 pr-8 text-xs text-slate-700 outline-none transition focus:border-emerald-600 focus:ring-2 focus:ring-emerald-600/10 disabled:cursor-not-allowed disabled:bg-stone-50'
            : 'block h-10 w-full appearance-none rounded-lg border border-stone-300 bg-white py-2.5 pl-3 pr-10 text-sm text-slate-900 outline-none transition focus:border-emerald-600 focus:ring-4 focus:ring-emerald-600/10 disabled:cursor-not-allowed disabled:bg-stone-50']) }}>
            {{ $slot }}
        </select>
        <x-ui.icon name="chevron-down" class="{{ $compact ? 'right-2.5 h-4 w-4' : 'right-3 h-4 w-4' }} pointer-events-none absolute top-1/2 -translate-y-1/2 text-slate-400" />
    </div>
    @if ($error)
        <x-ui.error :for="$error" />
    @endif
</div>
