@props(['label' => null])

<label class="inline-flex cursor-pointer items-center gap-3">
    <input type="checkbox" class="peer sr-only" {{ $attributes }}>
    <span class="relative h-6 w-11 rounded-full bg-stone-300 transition peer-checked:bg-emerald-700 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-emerald-600/20 after:absolute after:left-1 after:top-1 after:h-4 after:w-4 after:rounded-full after:bg-white after:transition peer-checked:after:translate-x-5"></span>
    @if ($label)
        <span class="text-sm text-slate-700">{{ $label }}</span>
    @endif
</label>
