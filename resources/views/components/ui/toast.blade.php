<div x-data="toastManager" x-on:toast.window="showToast($event.detail)" x-cloak x-show="open" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="translate-y-2 opacity-0" x-transition:enter-end="translate-y-0 opacity-100" x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0" class="fixed bottom-5 right-5 z-[70] w-[min(22rem,calc(100vw-2.5rem))] rounded-xl border border-stone-200 bg-white p-4 shadow-lg" role="status" aria-live="polite">
    <div class="flex items-start gap-3">
        <div class="mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-full" :class="{
            'bg-emerald-50 text-emerald-700': type === 'success',
            'bg-red-50 text-red-700': type === 'error',
            'bg-amber-50 text-amber-700': type === 'warning',
            'bg-sky-50 text-sky-700': type === 'info'
        }">
            <x-ui.icon name="check" class="h-4 w-4" x-show="type === 'success'" />
            <x-ui.icon name="alert-circle" class="h-4 w-4" x-show="type === 'error' || type === 'warning'" />
            <x-ui.icon name="info" class="h-4 w-4" x-show="type === 'info'" />
        </div>
        <div class="min-w-0 flex-1">
            <p x-show="title" x-text="title" class="text-sm font-semibold text-slate-900"></p>
            <p x-text="message" class="mt-0.5 text-sm text-slate-600"></p>
        </div>
        <button type="button" x-on:click="open = false" class="text-slate-400 hover:text-slate-700" aria-label="Tutup notifikasi">
            <x-ui.icon name="x" class="h-4 w-4" />
        </button>
    </div>
</div>
