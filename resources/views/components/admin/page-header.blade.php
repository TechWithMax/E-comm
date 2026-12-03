@props(['title', 'description' => null, 'eyebrow' => null])

<div class="mb-8 flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
    <div>
        @if($eyebrow)
            <p class="text-[10px] font-semibold uppercase tracking-[0.3em] text-rose">{{ $eyebrow }}</p>
        @endif
        <h2 class="mt-2 font-display text-3xl leading-tight sm:text-4xl">{{ $title }}</h2>
        @if($description)
            <p class="mt-2 max-w-2xl text-sm text-black/55">{{ $description }}</p>
        @endif
    </div>
    @isset($actions)
        <div class="flex flex-wrap items-center gap-3">{{ $actions }}</div>
    @endisset
</div>
