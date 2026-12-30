@props(['title', 'description' => null])

<div class="mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
    <div>
        <h1 class="text-xl font-semibold tracking-tight text-slate-900 sm:text-2xl">{{ $title }}</h1>
        @if ($description)
            <p class="mt-1.5 text-sm text-slate-500">{{ $description }}</p>
        @endif
    </div>
    @if (trim($slot) !== '')
        <div class="shrink-0">{{ $slot }}</div>
    @endif
</div>
