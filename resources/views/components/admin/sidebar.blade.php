@php
    $user = auth()->user();
    $initials = collect(explode(' ', $user->name))
        ->map(fn (string $part): string => substr($part, 0, 1))
        ->take(2)
        ->join('');
@endphp

<div>
    <div x-cloak x-show="mobileSidebarOpen" x-transition.opacity class="fixed inset-0 z-40 bg-slate-900/30 lg:hidden" x-on:click="mobileSidebarOpen = false" aria-hidden="true"></div>

    <aside class="fixed inset-y-0 left-0 z-50 flex w-64 -translate-x-full flex-col border-r border-stone-200 bg-white transition-all duration-200 lg:translate-x-0" :class="[
        sidebarCollapsed ? 'lg:w-20' : 'lg:w-64',
        mobileSidebarOpen ? 'translate-x-0' : '-translate-x-full'
    ]">
        <div class="flex h-16 items-center border-b border-stone-200 px-4" :class="sidebarCollapsed ? 'lg:justify-center' : 'justify-between'">
            <a href="{{ route('dashboard') }}" class="flex min-w-0 items-center gap-3 text-emerald-700" aria-label="Arifa Management">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-emerald-700 text-sm font-bold text-white">A</span>
                <span x-show="! sidebarCollapsed" x-transition class="truncate text-sm font-semibold tracking-wide">Arifa Management</span>
            </a>
            <button type="button" x-on:click="mobileSidebarOpen = false" class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-slate-500 hover:bg-stone-100 lg:hidden" aria-label="Tutup menu navigasi">
                <x-ui.icon name="x" class="h-5 w-5" />
            </button>
        </div>

        <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-5" aria-label="Navigasi utama">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition" :class="'{{ request()->routeIs('dashboard') ? 'bg-emerald-50 text-emerald-800' : 'text-slate-600 hover:bg-stone-100 hover:text-slate-900' }}'" x-on:click="mobileSidebarOpen = false">
                <x-ui.icon name="layout-dashboard" class="h-5 w-5 shrink-0" />
                <span x-show="! sidebarCollapsed" x-transition>Dashboard</span>
            </a>

            @foreach ([
                [
                    'label' => 'SHOPEE',
                    'items' => [
                        ['label' => 'Penjualan Shopee', 'icon' => 'shopping-bag', 'route' => 'sales.platform', 'platform' => 'shopee'],
                        ['label' => 'Iklan Shopee', 'icon' => 'megaphone', 'route' => 'advertisements.platform', 'platform' => 'shopee'],
                    ],
                ],
                [
                    'label' => 'TIKTOK',
                    'items' => [
                        ['label' => 'Penjualan TikTok', 'icon' => 'shopping-bag', 'route' => 'sales.platform', 'platform' => 'tiktok'],
                        ['label' => 'Iklan TikTok', 'icon' => 'megaphone', 'route' => 'advertisements.platform', 'platform' => 'tiktok'],
                    ],
                ],
            ] as $group)
                <li class="pt-4 first:pt-0">
                    <p x-show="! sidebarCollapsed" x-transition class="mb-2 px-3 text-[10px] font-semibold uppercase tracking-[.16em] text-slate-400">{{ $group['label'] }}</p>
                    @foreach ($group['items'] as $item)
                        @php
                            $isActive = request()->routeIs($item['route'])
                                && request()->route('platform') === $item['platform'];
                        @endphp
                        <a href="{{ route($item['route'], ['platform' => $item['platform']]) }}" class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition" :class="'{{ $isActive ? 'bg-emerald-50 text-emerald-800' : 'text-slate-600 hover:bg-stone-100 hover:text-slate-900' }}'" x-on:click="mobileSidebarOpen = false">
                            <x-ui.icon :name="$item['icon']" class="h-5 w-5 shrink-0" />
                            <span x-show="! sidebarCollapsed" x-transition>{{ $item['label'] }}</span>
                        </a>
                    @endforeach
                </li>
            @endforeach

            <li class="pt-4">
                <a href="{{ route('settings.index') }}" class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition" :class="'{{ request()->routeIs('settings.index') ? 'bg-emerald-50 text-emerald-800' : 'text-slate-600 hover:bg-stone-100 hover:text-slate-900' }}'" x-on:click="mobileSidebarOpen = false">
                    <x-ui.icon name="settings" class="h-5 w-5 shrink-0" />
                    <span x-show="! sidebarCollapsed" x-transition>Pengaturan</span>
                </a>
            </li>
        </nav>

        <div class="border-t border-stone-200 p-3">
            <div class="mb-2 flex items-center gap-3 rounded-lg px-2 py-2" :class="sidebarCollapsed ? 'lg:justify-center' : ''">
                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-xs font-semibold text-emerald-800">{{ $initials }}</div>
                <div x-show="! sidebarCollapsed" x-transition class="min-w-0">
                    <p class="truncate text-sm font-medium text-slate-800">{{ $user->name }}</p>
                    <p class="truncate text-xs text-slate-500">{{ '@'.$user->username }}</p>
                </div>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" x-on:click.prevent="$dispatch('confirm', { title: 'Keluar dari aplikasi?', message: 'Sesi Anda akan diakhiri.', form: $el.form })" class="flex w-full items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium text-slate-500 transition hover:bg-red-50 hover:text-red-700 focus:outline-none focus:ring-2 focus:ring-red-600/20" :class="sidebarCollapsed ? 'lg:justify-center' : ''">
                    <x-ui.icon name="log-out" class="h-5 w-5 shrink-0" />
                    <span x-show="! sidebarCollapsed" x-transition>Keluar</span>
                </button>
            </form>
        </div>
    </aside>
</div>
