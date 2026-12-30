<div {{ $attributes->merge(['class' => 'overflow-x-auto']) }}>
    <table class="min-w-full divide-y divide-stone-200 text-left text-sm">
        {{ $slot }}
    </table>
</div>
