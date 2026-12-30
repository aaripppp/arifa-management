@props(['amount' => '0'])

@php
    $value = (string) $amount;
    $negative = str_starts_with($value, '-');
    $value = ltrim($value, '+-');
    $whole = explode('.', $value, 2)[0] ?: '0';
    $whole = ltrim($whole, '0') ?: '0';
    $formatted = preg_replace('/\B(?=(\d{3})+(?!\d))/', '.', $whole);
@endphp

<span {{ $attributes }}>
    {{ $negative ? '-' : '' }}Rp {{ $formatted }}
</span>
