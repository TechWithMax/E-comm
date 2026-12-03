<header class="border-b border-black/5 bg-ivory/95 backdrop-blur">
    <div class="mx-auto flex h-20 max-w-7xl items-center justify-between px-4 sm:px-6 lg:px-8">
        <a href="{{ route('home') }}" class="font-display text-2xl tracking-tight">MAISON<span class="text-rose">.</span></a>
        <nav class="hidden items-center gap-8 text-sm md:flex">
            <a href="{{ route('shop') }}" class="hover:text-rose">Shop</a>
            <a href="{{ route('shop', ['category' => 'women']) }}" class="hover:text-rose">Women</a>
            <a href="{{ route('shop', ['category' => 'men']) }}" class="hover:text-rose">Men</a>
            <a href="{{ route('about') }}" class="hover:text-rose">About</a>
        </nav>
        <div class="flex items-center gap-4 text-sm">
            @auth
                <a href="{{ route('dashboard') }}" class="hidden sm:inline">Account</a>
            @else
                <a href="{{ route('login') }}">Sign in</a>
            @endauth
            <a href="{{ route('cart.index') }}" class="rounded-full border border-black/10 px-4 py-2 hover:bg-ink hover:text-white">Bag</a>
        </div>
    </div>
</header>
