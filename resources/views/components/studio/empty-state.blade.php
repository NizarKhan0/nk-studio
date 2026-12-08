@props([
    'title',
    'description',
    'icon' => 'sparkles',
])

<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center rounded-xl border border-dashed border-zinc-300 bg-zinc-50/70 px-6 py-10 text-center dark:border-zinc-700 dark:bg-zinc-900/40']) }}>
    <div class="flex size-11 items-center justify-center rounded-full bg-indigo-50 text-indigo-600 dark:bg-indigo-950/70 dark:text-indigo-400">
        <flux:icon :name="$icon" class="size-5" />
    </div>
    <h3 class="mt-3 text-sm font-semibold text-zinc-900 dark:text-zinc-100">{{ $title }}</h3>
    <p class="mt-1 max-w-md text-xs leading-relaxed text-zinc-600 dark:text-zinc-400">{{ $description }}</p>
    @if ($slot->isNotEmpty())
        <div class="mt-4">
            {{ $slot }}
        </div>
    @endif
</div>
