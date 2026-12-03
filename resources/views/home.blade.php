<x-store.layout title="Maison - Contemporary Fashion">
    <section class="mx-auto grid max-w-7xl items-center gap-12 px-4 py-20 sm:px-6 lg:grid-cols-2 lg:px-8">
        <div>
            <p class="text-xs uppercase tracking-[0.35em] text-rose">New season edit</p>
            <h1 class="mt-6 font-display text-5xl leading-tight sm:text-6xl">Quiet confidence,<br>considered style.</h1>
            <p class="mt-6 max-w-md text-black/60">Explore pieces designed for real life - refined essentials, modern silhouettes and enduring quality.</p>
            <div class="mt-10 flex gap-4">
                <a href="{{ route('shop') }}" class="bg-ink px-8 py-3 text-sm text-white hover:bg-rose">Shop collection</a>
                <a href="{{ route('about') }}" class="border border-ink px-8 py-3 text-sm hover:bg-ink hover:text-white">Our story</a>
            </div>
        </div>
        <div class="aspect-[4/5] bg-cream">
            <div class="flex h-full items-center justify-center font-display text-7xl text-black/10">MAISON</div>
        </div>
    </section>
    <section class="border-y border-black/5 bg-white/60 py-16 text-center">
        <p class="text-xs uppercase tracking-[0.3em] text-black/50">Thoughtfully curated</p>
        <h2 class="mt-4 font-display text-3xl">Fashion that feels like you</h2>
        <p class="mx-auto mt-4 max-w-xl text-sm text-black/60">Catalogue, cart and checkout will connect here once the product database is ready.</p>
    </section>
</x-store.layout>
