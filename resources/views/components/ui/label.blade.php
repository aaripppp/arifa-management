@props(['for', 'required' => false])

<label for="{{ $for }}" {{ $attributes->merge(['class' => 'mb-1.5 block text-sm font-medium text-slate-700']) }}>
    {{ $slot }}
    @if ($required)
        <span class="text-red-600" aria-hidden="true">*</span>
    @endif
</label>
