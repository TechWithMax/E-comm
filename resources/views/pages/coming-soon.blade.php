<x-store.layout :title="$title.' - '.config('app.name')">
    <section class="mx-auto max-w-3xl px-4 py-32 text-center sm:px-6">
        <p class="text-xs uppercase tracking-[0.3em] text-rose">{{ $title }}</p>
        <h1 class="mt-6 font-display text-4xl">This space is being prepared</h1>
        <p class="mt-4 text-sm text-black/60">{{ $title }} will be connected to live database records in the next implementation phase.</p>
        <a href="{{ route('home') }}" class="mt-8 inline-block border border-ink px-6 py-3 text-sm hover:bg-ink hover:text-white">Back to home</a>
    </section>
</x-store.layout>
