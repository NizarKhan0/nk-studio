@props([
    'label',
    'value',
    'hint' => null,
    'icon' => 'squares-2x2',
])

<div {{ $attributes->merge(['class' => 'rounded-xl border border-zinc-200 bg-white p-4 shadow-2xs dark:border-zinc-700/80 dark:bg-zinc-900/70']) }}>
    <div class="flex items-center justify-between gap-2">
        <span class="text-xs font-medium tracking-wide text-zinc-500 uppercase dark:text-zinc-400">{{ $label }}</span>
        <flux:icon :name="$icon" class="size-4 text-zinc-400 dark:text-zinc-500" />
    </div>
    <p class="mt-2 text-2xl font-semibold tracking-tight text-zinc-900 dark:text-zinc-50">{{ $value }}</p>
    @if ($hint)
        <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">{{ $hint }}</p>
    @endif
</div>
