@props([
    'label' => '',
    'value' => '',
    'hint' => null,
    'icon' => null,
    'tone' => 'zinc',
])

@php
    $toneClasses = match ($tone) {
        'emerald' => 'text-emerald-600 dark:text-emerald-400',
        'amber' => 'text-amber-600 dark:text-amber-400',
        'rose' => 'text-rose-600 dark:text-rose-400',
        default => 'text-zinc-900 dark:text-white',
    };
@endphp

<flux:card class="space-y-1">
    <div class="flex items-center justify-between gap-2">
        <p class="text-xs font-medium uppercase tracking-wide text-zinc-500">{{ $label }}</p>
        @if ($icon)
            <flux:icon :name="$icon" class="size-4 text-zinc-400" />
        @endif
    </div>
    <p class="text-2xl font-bold tabular-nums {{ $toneClasses }}">{{ $value }}</p>
    @if ($hint)
        <p class="text-xs text-zinc-500">{{ $hint }}</p>
    @endif
</flux:card>
