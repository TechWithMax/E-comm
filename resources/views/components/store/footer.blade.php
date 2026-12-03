<footer class="mt-24 border-t border-black/5 bg-cream py-16">
    <div class="mx-auto grid max-w-7xl gap-10 px-4 sm:px-6 lg:grid-cols-4 lg:px-8">
        <div>
            <div class="font-display text-2xl">MAISON<span class="text-rose">.</span></div>
            <p class="mt-4 max-w-xs text-sm text-black/60">Contemporary pieces for a considered wardrobe. Made to be worn, kept and loved.</p>
        </div>
        <div>
            <h3 class="text-xs font-semibold uppercase tracking-widest">Explore</h3>
            <ul class="mt-4 space-y-2 text-sm text-black/60">
                <li><a href="{{ route('shop') }}">All products</a></li>
                <li><a href="{{ route('about') }}">Our story</a></li>
                <li><a href="{{ route('contact') }}">Contact</a></li>
            </ul>
        </div>
        <div>
            <h3 class="text-xs font-semibold uppercase tracking-widest">Help</h3>
            <ul class="mt-4 space-y-2 text-sm text-black/60">
                <li><a href="{{ route('shipping') }}">Shipping & returns</a></li>
                <li><a href="{{ route('privacy') }}">Privacy</a></li>
                <li><a href="{{ route('terms') }}">Terms</a></li>
            </ul>
        </div>
        <div>
            <h3 class="text-xs font-semibold uppercase tracking-widest">Newsletter</h3>
            <p class="mt-4 text-sm text-black/60">Early access to new collections.</p>
            <form class="mt-4 flex" action="#" method="post" x-data @submit.prevent="$dispatch('notify', 'Newsletter signup will be available soon.')">
                @csrf
                <input type="email" required placeholder="Email address" class="w-full border border-black/10 bg-transparent px-3 py-2 text-sm outline-none focus:border-rose">
                <button class="bg-ink px-4 text-sm text-white" type="submit">Join</button>
            </form>
        </div>
    </div>
</footer>
