@props(['title' => 'Arifa Management'])

@php
    $user = auth()->user();
@endphp

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} · {{ config('app.name', 'Arifa Management') }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}?v=20261230">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen bg-stone-50 text-slate-900 antialiased" x-data="adminShell">
    <div class="min-h-screen">
        <x-admin.sidebar />

        <div class="min-h-screen transition-[padding] duration-200" :class="sidebarCollapsed ? 'lg:pl-20' : 'lg:pl-64'">
            <header class="sticky top-0 z-30 border-b border-stone-200/80 bg-white/95 backdrop-blur">
                <div class="flex h-16 items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
                    <div class="flex min-w-0 items-center gap-3">
                        <button type="button" x-on:click="mobileSidebarOpen = true" class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-500 hover:bg-stone-100 hover:text-slate-900 focus:outline-none focus:ring-2 focus:ring-emerald-600/30 lg:hidden" aria-label="Buka menu navigasi">
                            <x-ui.icon name="menu" class="h-5 w-5" />
                        </button>
                        <button type="button" x-on:click="sidebarCollapsed = ! sidebarCollapsed" class="hidden h-9 w-9 items-center justify-center rounded-lg text-slate-500 hover:bg-stone-100 hover:text-slate-900 focus:outline-none focus:ring-2 focus:ring-emerald-600/30 lg:inline-flex" aria-label="Perkecil atau lebarkan sidebar">
                            <x-ui.icon name="panel-left" class="h-5 w-5" />
                        </button>
                        <div class="min-w-0">
                            <p class="truncate text-sm font-semibold text-slate-900">{{ $title }}</p>
                            <p class="hidden text-xs text-slate-500 sm:block">Arifa Collection</p>
                        </div>
                    </div>

                    <div class="flex items-center gap-3">
                        <div class="hidden text-right sm:block">
                            <p class="text-sm font-medium text-slate-800">{{ auth()->user()->name }}</p>
                            <p class="text-xs text-slate-500">{{ '@'.$user->username }}</p>
                        </div>
                        <div class="flex h-9 w-9 items-center justify-center rounded-full bg-emerald-100 text-xs font-semibold text-emerald-800">
                            {{ collect(explode(' ', $user->name))->map(fn (string $part): string => substr($part, 0, 1))->take(2)->join('') }}
                        </div>
                    </div>
                </div>
            </header>

            <main class="px-4 py-6 sm:px-6 lg:px-8">
                {{ $slot }}
            </main>
        </div>
    </div>

    <x-ui.toast />
    <x-ui.confirmation-dialog />

    @livewireScripts
</body>
</html>
