@props([
    'title',
    'description',
])

<div class="flex w-full flex-col">
    <h1 class="font-display text-2xl font-bold tracking-tight text-slate-950 sm:text-3xl">{{ $title }}</h1>
    <p class="mt-2 text-sm leading-relaxed text-slate-500">{{ $description }}</p>
</div>
