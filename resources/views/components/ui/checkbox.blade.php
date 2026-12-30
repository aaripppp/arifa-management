@props(['label' => null])

<label class="inline-flex items-center gap-2.5 text-sm text-slate-700">
    <input type="checkbox" {{ $attributes->merge(['class' => 'h-4 w-4 rounded border-stone-300 text-emerald-700 focus:ring-emerald-600/25']) }}>
    @if ($label)
        <span>{{ $label }}</span>
    @else
        {{ $slot }}
    @endif
</label>
