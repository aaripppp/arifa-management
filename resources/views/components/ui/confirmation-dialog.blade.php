<div x-data="confirmationDialog" x-on:confirm.window="show($event.detail)" x-on:keydown.escape.window="close()" x-cloak x-show="open" x-trap.noscroll="open" class="relative z-[60]" role="dialog" aria-modal="true" aria-labelledby="confirmation-title">
    <div x-show="open" x-transition.opacity class="fixed inset-0 bg-slate-900/30" x-on:click="close()"></div>
    <div class="fixed inset-0 flex items-center justify-center p-4">
        <div x-show="open" x-transition class="w-full max-w-sm rounded-xl border border-stone-200 bg-white p-5 shadow-xl" x-on:click.stop>
            <div class="flex items-start gap-3">
                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-amber-50 text-amber-700">
                    <x-ui.icon name="help-circle" class="h-5 w-5" />
                </div>
                <div>
                    <h2 id="confirmation-title" x-text="title" class="text-base font-semibold text-slate-900"></h2>
                    <p x-text="message" class="mt-1 text-sm leading-5 text-slate-500"></p>
                </div>
            </div>
            <div class="mt-5 flex justify-end gap-2">
                <x-ui.button variant="secondary" x-on:click="close()">Batal</x-ui.button>
                <x-ui.button variant="danger" x-on:click="confirm()">Lanjutkan</x-ui.button>
            </div>
        </div>
    </div>
</div>
