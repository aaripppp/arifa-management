@props(['label' => null, 'error' => null, 'required' => false])

<div>
    @if ($label)
        <x-ui.label :for="$attributes->get('id', $attributes->get('name'))" :required="$required">{{ $label }}</x-ui.label>
    @endif
    <textarea {{ $attributes->merge(['class' => 'block min-h-24 w-full rounded-lg border border-stone-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-emerald-600 focus:ring-4 focus:ring-emerald-600/10 disabled:cursor-not-allowed disabled:bg-stone-50']) }}>{{ $slot }}</textarea>
    @if ($error)
        <x-ui.error :for="$error" />
    @endif
</div>
