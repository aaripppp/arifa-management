<div class="min-h-screen bg-stone-50 text-slate-900">
    <div class="mx-auto flex min-h-screen w-full max-w-7xl items-center justify-center px-6 py-12 sm:px-8">
        <div class="grid w-full max-w-5xl overflow-hidden rounded-3xl border border-stone-200 bg-white shadow-xl shadow-emerald-950/5 lg:grid-cols-[1.05fr_0.95fr]">
            <div class="hidden flex-col justify-between bg-emerald-700 p-12 text-white lg:flex">
                <div>
                    <div class="mb-10 flex items-center gap-3">
                        <div class="flex h-11 w-11 items-center justify-center rounded-2xl bg-white/15 text-lg font-bold">A</div>
                        <span class="text-lg font-semibold tracking-wide">Arifa Management</span>
                    </div>
                    <p class="max-w-sm text-4xl font-semibold leading-tight tracking-tight">
                        Kelola Arifa Collection dengan lebih sederhana.
                    </p>
                    <p class="mt-5 max-w-sm text-base leading-relaxed text-emerald-100">
                        Satu ruang kerja untuk membantu operasional tetap rapi, fokus, dan terkendali.
                    </p>
                </div>
                <p class="text-sm text-emerald-200">Arifa Collection</p>
            </div>

            <div class="p-7 sm:p-12">
                <div class="mb-10 lg:hidden">
                    <p class="text-xl font-semibold text-emerald-700">Arifa Management</p>
                    <p class="mt-1 text-sm text-slate-500">Arifa Collection</p>
                </div>

                <div class="mb-8">
                    <p class="mb-3 text-sm font-medium uppercase tracking-[0.2em] text-emerald-600">Selamat datang</p>
                    <h1 class="text-3xl font-semibold tracking-tight text-slate-900">Masuk ke akun Anda</h1>
                    <p class="mt-2 text-sm leading-6 text-slate-500">Gunakan username dan password untuk melanjutkan.</p>
                </div>

                <form wire:submit="authenticate" class="space-y-5">
                    <div>
                        <label for="username" class="mb-2 block text-sm font-medium text-slate-700">Username</label>
                        <input id="username" type="text" wire:model="username" autocomplete="username" autofocus class="block w-full rounded-xl border border-stone-300 bg-white px-4 py-3 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-emerald-600 focus:ring-4 focus:ring-emerald-600/10" placeholder="Masukkan username">
                        @error('username')
                            <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div x-data="{ show: false }">
                        <label for="password" class="mb-2 block text-sm font-medium text-slate-700">Password</label>
                        <div class="relative">
                            <input id="password" x-bind:type="show ? 'text' : 'password'" wire:model="password" autocomplete="current-password" class="block w-full rounded-xl border border-stone-300 bg-white px-4 py-3 pr-20 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-emerald-600 focus:ring-4 focus:ring-emerald-600/10" placeholder="Masukkan password">
                            <button type="button" x-on:click="show = !show" class="absolute inset-y-0 right-0 px-4 text-sm font-medium text-slate-500 hover:text-emerald-700">
                                <span x-text="show ? 'Sembunyikan' : 'Lihat'"></span>
                            </button>
                        </div>
                        @error('password')
                            <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <label class="flex items-center gap-3 text-sm text-slate-600">
                        <input type="checkbox" wire:model="remember" class="h-4 w-4 rounded border-stone-300 text-emerald-600 focus:ring-emerald-600">
                        Ingat saya
                    </label>

                    <button type="submit" wire:loading.attr="disabled" wire:target="authenticate" class="flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-700 px-4 py-3.5 text-sm font-semibold text-white transition hover:bg-emerald-800 focus:outline-none focus:ring-4 focus:ring-emerald-600/20 disabled:cursor-not-allowed disabled:opacity-70">
                        <svg wire:loading wire:target="authenticate" class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                        </svg>
                        <span wire:loading.remove wire:target="authenticate">Masuk</span>
                        <span wire:loading wire:target="authenticate">Memeriksa...</span>
                    </button>
                </form>

                <p class="mt-10 text-center text-xs text-slate-400">© {{ date('Y') }} Arifa Collection</p>
            </div>
        </div>
    </div>
</div>
