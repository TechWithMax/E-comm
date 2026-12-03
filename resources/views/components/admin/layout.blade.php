@props(['title' => 'Administration'])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} · {{ config('app.name', 'Maison') }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700|cormorant-garamond:500,600" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full bg-[#F3F0E9] font-sans text-ink antialiased" x-data="{ sidebarOpen: false }">
    <div class="min-h-screen lg:pl-72">
        <div class="fixed inset-0 z-40 bg-black/40 lg:hidden" x-show="sidebarOpen" x-transition.opacity @click="sidebarOpen = false" style="display: none"></div>

        <aside class="fixed inset-y-0 left-0 z-50 flex w-72 -translate-x-full flex-col bg-ink text-white transition-transform duration-200 lg:translate-x-0" :class="{ 'translate-x-0': sidebarOpen }">
            <div class="flex h-20 items-center justify-between border-b border-white/10 px-6">
                <a href="{{ route('admin.dashboard') }}" class="font-display text-2xl tracking-wide">MAISON<span class="text-rose">.</span></a>
                <button type="button" class="text-white/60 hover:text-white lg:hidden" @click="sidebarOpen = false" aria-label="Close menu">✕</button>
            </div>

            <nav class="flex-1 space-y-1 overflow-y-auto px-4 py-6 text-sm">
                <p class="px-3 pb-2 text-[10px] font-semibold uppercase tracking-[0.3em] text-white/35">Overview</p>
                @if(auth()->user()->hasPermission('dashboard.view'))
                    <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 rounded-lg px-3 py-2.5 transition {{ request()->routeIs('admin.dashboard') ? 'bg-white/12 text-white' : 'text-white/65 hover:bg-white/5 hover:text-white' }}">
                        <span class="text-base">◫</span> Dashboard
                    </a>
                @endif

                @if(auth()->user()->hasPermission('products.view'))
                    <p class="px-3 pb-2 pt-6 text-[10px] font-semibold uppercase tracking-[0.3em] text-white/35">Catalogue</p>
                    <a href="{{ route('admin.products.index') }}" class="flex items-center gap-3 rounded-lg px-3 py-2.5 transition {{ request()->routeIs('admin.products.*') ? 'bg-white/12 text-white' : 'text-white/65 hover:bg-white/5 hover:text-white' }}">
                        <span class="text-base">◇</span> Products
                    </a>
                @endif
                @if(auth()->user()->hasPermission('categories.manage'))
                    <a href="{{ route('admin.categories.index') }}" class="flex items-center gap-3 rounded-lg px-3 py-2.5 transition {{ request()->routeIs('admin.categories.*') ? 'bg-white/12 text-white' : 'text-white/65 hover:bg-white/5 hover:text-white' }}">
                        <span class="text-base">▤</span> Categories
                    </a>
                    <a href="{{ route('admin.sizes.index') }}" class="flex items-center gap-3 rounded-lg px-3 py-2.5 transition {{ request()->routeIs('admin.sizes.*', 'admin.colours.*') ? 'bg-white/12 text-white' : 'text-white/65 hover:bg-white/5 hover:text-white' }}">
                        <span class="text-base">◐</span> Sizes &amp; colours
                    </a>
                @endif
                @if(auth()->user()->hasPermission('brands.manage'))
                    <a href="{{ route('admin.brands.index') }}" class="flex items-center gap-3 rounded-lg px-3 py-2.5 transition {{ request()->routeIs('admin.brands.*') ? 'bg-white/12 text-white' : 'text-white/65 hover:bg-white/5 hover:text-white' }}">
                        <span class="text-base">⌘</span> Brands
                    </a>
                @endif

                @if(auth()->user()->hasPermission('inventory.view'))
                    <p class="px-3 pb-2 pt-6 text-[10px] font-semibold uppercase tracking-[0.3em] text-white/35">Operations</p>
                    <a href="{{ route('admin.inventory.index') }}" class="flex items-center gap-3 rounded-lg px-3 py-2.5 transition {{ request()->routeIs('admin.inventory.index') ? 'bg-white/12 text-white' : 'text-white/65 hover:bg-white/5 hover:text-white' }}">
                        <span class="text-base">▦</span> Inventory
                    </a>
                    <a href="{{ route('admin.inventory.history') }}" class="flex items-center gap-3 rounded-lg px-3 py-2.5 transition {{ request()->routeIs('admin.inventory.history') ? 'bg-white/12 text-white' : 'text-white/65 hover:bg-white/5 hover:text-white' }}">
                        <span class="text-base">↻</span> Stock history
                    </a>
                @endif

                @if(auth()->user()->hasPermission('users.manage'))
                    <p class="px-3 pb-2 pt-6 text-[10px] font-semibold uppercase tracking-[0.3em] text-white/35">Access</p>
                    <a href="{{ route('admin.users.index') }}" class="flex items-center gap-3 rounded-lg px-3 py-2.5 transition {{ request()->routeIs('admin.users.*') ? 'bg-white/12 text-white' : 'text-white/65 hover:bg-white/5 hover:text-white' }}">
                        <span class="text-base">◎</span> Team &amp; roles
                    </a>
                @endif
            </nav>

            <div class="border-t border-white/10 p-5">
                <a href="{{ route('home') }}" target="_blank" rel="noopener" class="flex items-center justify-between rounded-lg bg-white/5 px-3 py-2.5 text-xs text-white/65 hover:bg-white/10 hover:text-white">
                    <span>View storefront</span><span>↗</span>
                </a>
            </div>
        </aside>

        <header class="sticky top-0 z-30 border-b border-black/5 bg-[#F3F0E9]/90 backdrop-blur">
            <div class="flex h-20 items-center justify-between gap-4 px-4 sm:px-6 lg:px-10">
                <div class="flex items-center gap-3">
                    <button type="button" class="rounded-lg border border-black/10 p-2 text-lg lg:hidden" @click="sidebarOpen = true" aria-label="Open menu">☰</button>
                    <div>
                        <p class="text-[10px] font-semibold uppercase tracking-[0.28em] text-black/40">Administration</p>
                        <h1 class="font-display text-2xl leading-tight">{{ $title }}</h1>
                    </div>
                </div>
                <div class="flex items-center gap-4">
                    <a href="{{ route('home') }}" class="hidden text-xs text-black/55 hover:text-ink sm:inline">Storefront ↗</a>
                    <div class="flex items-center gap-3 border-l border-black/10 pl-4">
                        <div class="flex h-9 w-9 items-center justify-center rounded-full bg-ink text-xs font-semibold text-white">
                            {{ str(auth()->user()->name)->substr(0, 1)->upper() }}
                        </div>
                        <div class="hidden text-right sm:block">
                            <p class="text-xs font-semibold">{{ auth()->user()->name }}</p>
                            <p class="text-[10px] uppercase tracking-wider text-black/40">{{ auth()->user()->role?->name ?? 'Staff' }}</p>
                        </div>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="text-xs text-black/45 hover:text-rose">Sign out</button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        <main class="px-4 py-8 sm:px-6 lg:px-10 lg:py-10">
            @if(session('success'))
                <div class="mb-6 flex items-start justify-between gap-4 rounded-xl border border-emerald-200 bg-emerald-50 px-5 py-4 text-sm text-emerald-800" x-data="{ show: true }" x-show="show">
                    <span>{{ session('success') }}</span>
                    <button type="button" class="text-emerald-600" @click="show = false">✕</button>
                </div>
            @endif
            @if(session('error'))
                <div class="mb-6 flex items-start justify-between gap-4 rounded-xl border border-rose/20 bg-rose/10 px-5 py-4 text-sm text-rose" x-data="{ show: true }" x-show="show">
                    <span>{{ session('error') }}</span>
                    <button type="button" @click="show = false">✕</button>
                </div>
            @endif
            @if($errors->any())
                <div class="mb-6 rounded-xl border border-rose/20 bg-rose/10 px-5 py-4 text-sm text-rose">
                    <p class="font-semibold">Please review the highlighted fields.</p>
                    <ul class="mt-2 list-inside list-disc space-y-1 text-xs">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{ $slot }}
        </main>
    </div>
</body>
</html>
