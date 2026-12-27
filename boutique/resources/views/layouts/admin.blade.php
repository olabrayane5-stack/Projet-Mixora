<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Administration') — {{ $store['name'] }} Admin</title>
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Crect width='64' height='64' rx='14' fill='%230f6b5c'/%3E%3Ctext x='32' y='44' font-family='Georgia,serif' font-size='34' font-weight='700' fill='%23f3e8c6' text-anchor='middle'%3EM%3C/text%3E%3C/svg%3E">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#F6F5F0] text-ink antialiased" x-data="{ sidebar: false }" x-on:keydown.escape.window="sidebar = false">
    <a href="#admin-content" class="sr-only z-50 rounded-[10px] bg-emerald-brand px-4 py-2 text-sm font-semibold text-white focus:not-sr-only focus:fixed focus:top-3 focus:left-3">
        Aller au contenu
    </a>

    <div class="lg:flex">
        {{-- Barre latérale (bureau) : fixe, pleine hauteur, défilement interne dans le menu --}}
        <aside class="fixed inset-y-0 left-0 z-40 hidden w-64 overflow-hidden lg:block" style="top: 0; height: 100vh">
            <x-admin.sidebar />
        </aside>

        {{-- Barre latérale (mobile) --}}
        <div x-cloak x-show="sidebar" class="fixed inset-0 z-50 lg:hidden" role="dialog" aria-modal="true" aria-label="Menu administration">
            <div
                x-show="sidebar"
                x-transition.opacity.duration.200ms
                class="absolute inset-0 bg-ink/50"
                x-on:click="sidebar = false"
            ></div>
            <aside
                x-show="sidebar"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="-translate-x-full"
                x-transition:enter-end="translate-x-0"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="translate-x-0"
                x-transition:leave-end="-translate-x-full"
                class="absolute inset-y-0 left-0 w-72 max-w-[85%] shadow-soft"
                style="top: 0; height: 100vh"
            >
                <x-admin.sidebar />
            </aside>
        </div>

        <div class="flex min-h-screen min-w-0 flex-1 flex-col lg:pl-64">
            {{-- Barre supérieure (mobile) --}}
            <header class="sticky top-0 z-30 flex h-14 items-center gap-3 border-b border-line bg-white/95 px-4 backdrop-blur lg:hidden">
                <button
                    type="button"
                    class="inline-flex h-11 w-11 flex-none items-center justify-center rounded-[9px] border border-line bg-white text-ink hover:bg-cream"
                    x-on:click="sidebar = true"
                    aria-label="Ouvrir le menu administration"
                >
                    <x-icon name="menu" class="h-5 w-5" />
                </button>
                <p class="flex-1 font-serif text-base font-bold tracking-[3px] text-emerald-brand">{{ $store['name'] }} <span class="font-sans text-xs font-semibold tracking-[1.5px] text-muted uppercase">Admin</span></p>
                <span class="flex h-9 w-9 flex-none items-center justify-center rounded-full bg-emerald-brand font-serif text-sm font-bold text-white" aria-hidden="true">
                    {{ auth()->user() ? mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) : 'M' }}
                </span>
            </header>

            <main id="admin-content" class="mx-auto w-full max-w-6xl flex-1 px-4 py-6 sm:px-6 lg:px-8">
                @if (trim($__env->yieldContent('heading')) !== '')
                    <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
                        <div>
                            <h1 class="font-serif text-2xl text-ink">@yield('heading')</h1>
                            @hasSection('subheading')
                                <p class="mt-1 text-sm text-muted">@yield('subheading')</p>
                            @endif
                        </div>
                        @hasSection('actions')
                            <div class="flex flex-wrap items-center gap-2">@yield('actions')</div>
                        @endif
                    </div>
                @endif

                @yield('content')
            </main>

            <footer class="border-t border-line px-4 py-4 text-center text-xs text-muted sm:px-6 lg:px-8">
                {{ $store['name'] }} Admin — v1.0 · Connecté(e) en tant que {{ auth()->user()?->name }} ({{ auth()->user()?->role?->label() }})
            </footer>
        </div>
    </div>

    {{-- Notifications --}}
    <div class="pointer-events-none fixed inset-x-4 top-4 z-[60] mx-auto flex max-w-md flex-col gap-2 sm:inset-x-auto sm:right-5 sm:mx-0 sm:w-full">
        @if (session('success'))
            <x-ui.toast type="success" :message="session('success')" />
        @endif
        @if (session('error'))
            <x-ui.toast type="error" :message="session('error')" />
        @endif
    </div>
</body>
</html>
