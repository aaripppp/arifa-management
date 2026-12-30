@props(['paginator' => null])

@if ($paginator && $paginator->hasPages())
    <div class="flex items-center justify-between gap-4 border-t border-stone-200 px-4 py-3 text-sm">
        <p class="text-slate-500">Menampilkan {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} dari {{ $paginator->total() }}</p>
        <div class="flex items-center gap-1">
            @if ($paginator->onFirstPage())
                <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-slate-300"><x-ui.icon name="chevron-left" class="h-4 w-4" /></span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-slate-500 hover:bg-stone-100"><x-ui.icon name="chevron-left" class="h-4 w-4" /></a>
            @endif
            <span class="px-2 text-slate-600">Halaman {{ $paginator->currentPage() }}</span>
            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-slate-500 hover:bg-stone-100"><x-ui.icon name="chevron-right" class="h-4 w-4" /></a>
            @else
                <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-slate-300"><x-ui.icon name="chevron-right" class="h-4 w-4" /></span>
            @endif
        </div>
    </div>
@endif
