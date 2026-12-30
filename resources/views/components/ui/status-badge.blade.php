@props(['status' => 'neutral'])

@php
    $styles = [
        'success' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/15',
        'warning' => 'bg-amber-50 text-amber-700 ring-amber-600/15',
        'danger' => 'bg-red-50 text-red-700 ring-red-600/15',
        'info' => 'bg-sky-50 text-sky-700 ring-sky-600/15',
        'neutral' => 'bg-stone-100 text-slate-600 ring-stone-500/10',
    ];
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium ring-1 ring-inset '.$styles[$status]]) }}>
    {{ $slot }}
</span>
