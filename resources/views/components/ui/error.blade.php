@props(['for' => null])

@if ($for)
    @error($for)
        <p {{ $attributes->merge(['class' => 'mt-1.5 text-xs text-red-600']) }}>{{ $message }}</p>
    @enderror
@else
    @if ($errors->any())
        <p {{ $attributes->merge(['class' => 'mt-1.5 text-xs text-red-600']) }}>{{ $errors->first() }}</p>
    @endif
@endif
