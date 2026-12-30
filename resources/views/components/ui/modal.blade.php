@props(['name' => 'modal'])

<div x-data="modal" x-on:open-{{ $name }}.window="show()" x-on:close-{{ $name }}.window="close()" x-on:keydown.escape.window="close()" x-cloak x-show="open" x-trap.noscroll="open" class="relative z-50" role="dialog" aria-modal="true">
    <div x-show="open" x-transition.opacity class="fixed inset-0 bg-slate-900/30" x-on:click="close()"></div>
    <div class="fixed inset-0 flex items-center justify-center overflow-y-auto p-4">
        <div x-show="open" x-transition class="w-full max-w-lg rounded-xl border border-stone-200 bg-white shadow-xl" x-on:click.stop>
            {{ $slot }}
        </div>
    </div>
</div>
