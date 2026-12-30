@props([
    'variant' => 'primary',
    'type' => 'button',
    'loading' => false,
])

@php
    $variants = [
        'primary' => 'bg-emerald-700 text-white hover:bg-emerald-800 focus:ring-emerald-600/25',
        'secondary' => 'border border-stone-300 bg-white text-slate-700 hover:bg-stone-50 focus:ring-slate-500/20',
        'danger' => 'bg-red-600 text-white hover:bg-red-700 focus:ring-red-600/25',
        'ghost' => 'text-slate-600 hover:bg-stone-100 hover:text-slate-900 focus:ring-slate-500/20',
    ];
@endphp

<button type="{{ $type }}" @disabled($loading) {{ $attributes->merge(['class' => 'inline-flex items-center justify-center gap-2 rounded-lg px-3.5 py-2.5 text-sm font-medium transition focus:outline-none focus:ring-4 disabled:cursor-not-allowed disabled:opacity-60 '.$variants[$variant]]) }}>
    @if ($loading)
        <span class="h-4 w-4 animate-spin rounded-full border-2 border-current border-r-transparent" aria-hidden="true"></span>
    @endif
    {{ $slot }}
</button>
