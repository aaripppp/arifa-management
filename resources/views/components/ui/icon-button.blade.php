@props(['label', 'type' => 'button'])

<button type="{{ $type }}" aria-label="{{ $label }}" title="{{ $label }}" {{ $attributes->merge(['class' => 'inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-slate-500 transition hover:bg-stone-100 hover:text-slate-900 focus:outline-none focus:ring-2 focus:ring-emerald-600/25 disabled:cursor-not-allowed disabled:opacity-50']) }}>
    {{ $slot }}
</button>
