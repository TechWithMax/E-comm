@props(['status'])

@php
    $map = [
        'active' => ['Active', 'bg-emerald-50 text-emerald-700 border-emerald-200'],
        'draft' => ['Draft', 'bg-amber-50 text-amber-700 border-amber-200'],
        'archived' => ['Archived', 'bg-stone-100 text-stone-600 border-stone-200'],
        'in_stock' => ['In stock', 'bg-emerald-50 text-emerald-700 border-emerald-200'],
        'low_stock' => ['Low stock', 'bg-amber-50 text-amber-700 border-amber-200'],
        'out_of_stock' => ['Out of stock', 'bg-rose/10 text-rose border-rose/20'],
    ];
    [$label, $classes] = $map[$status] ?? [str($status)->replace('_', ' ')->title(), 'bg-stone-100 text-stone-600 border-stone-200'];
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex rounded-full border px-2.5 py-1 text-[10px] font-semibold uppercase tracking-wider '.$classes]) }}>
    {{ $label }}
</span>
