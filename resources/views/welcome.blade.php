<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head', ['title' => config('app.name', 'NK Studio')])
    </head>
    <body class="min-h-screen bg-zinc-50 text-zinc-900 antialiased dark:bg-zinc-950 dark:text-zinc-100">
        <div class="mx-auto flex min-h-screen max-w-5xl flex-col justify-between px-6 py-10">
            <header class="flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="flex size-9 items-center justify-center rounded-lg bg-accent-content text-white shadow-xs">
                        <x-app-logo-icon class="size-5 text-white" />
                    </div>
                    <div>
                        <p class="text-sm font-semibold tracking-tight">{{ config('app.name', 'NK Studio') }}</p>
                        <p class="text-xs text-zinc-500 dark:text-zinc-400">Think. Create. Produce.</p>
                    </div>
                </div>

                <div class="flex items-center gap-3">
                    @auth
                        <flux:button variant="primary" :href="route('dashboard')" wire:navigate>
                            {{ __('Open Workspace') }}
                        </flux:button>
                    @else
                        <flux:button variant="primary" :href="route('login')" wire:navigate>
                            {{ __('Log in') }}
                        </flux:button>
                    @endauth
                </div>
            </header>

            <main class="my-16 grid gap-10 lg:grid-cols-12 lg:items-center">
                <div class="lg:col-span-7">
                    <span class="inline-flex items-center gap-2 rounded-full border border-indigo-200 bg-indigo-50 px-3 py-1 text-xs font-medium text-indigo-700 dark:border-indigo-900 dark:bg-indigo-950/70 dark:text-indigo-300">
                        {{ __('Private Creative Workspace • Invite-Only') }}
                    </span>
                    <h1 class="mt-5 text-4xl font-semibold tracking-tight text-zinc-950 sm:text-5xl dark:text-white">
                        Daripada idea kepada hasil kreatif sebenar, dalam satu platform.
                    </h1>
                    <p class="mt-4 max-w-xl text-base leading-relaxed text-zinc-600 dark:text-zinc-400">
                        Organize creative briefs, Brand Kits, projects and versioned private assets inside your isolated personal workspace—ready for progressive AI studios.
                    </p>
                    <div class="mt-7 flex flex-wrap items-center gap-3">
                        @auth
                            <flux:button variant="primary" :href="route('dashboard')" wire:navigate>
                                {{ __('Go to Quick Create') }}
                            </flux:button>
                        @else
                            <flux:button variant="primary" :href="route('login')" wire:navigate>
                                {{ __('Sign in to Workspace') }}
                            </flux:button>
                        @endauth
                    </div>
                </div>

                <div class="grid gap-3 sm:grid-cols-2 lg:col-span-5">
                    <div class="rounded-xl border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-900">
                        <p class="text-xs font-semibold text-indigo-600 dark:text-indigo-400">01 • Quick Create</p>
                        <p class="mt-1 text-sm font-medium">Zero mandatory setup</p>
                        <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">Save briefs, notes and reference uploads straight into My Creations.</p>
                    </div>
                    <div class="rounded-xl border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-900">
                        <p class="text-xs font-semibold text-indigo-600 dark:text-indigo-400">02 • Brand Kits</p>
                        <p class="mt-1 text-sm font-medium">Reusable brand memory</p>
                        <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">Keep voice, identity and verified brand facts consistent across projects.</p>
                    </div>
                    <div class="rounded-xl border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-900">
                        <p class="text-xs font-semibold text-indigo-600 dark:text-indigo-400">03 • Immutable Versions</p>
                        <p class="mt-1 text-sm font-medium">Originals always preserved</p>
                        <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">Iterate freely and restore any earlier version at zero extra cost.</p>
                    </div>
                    <div class="rounded-xl border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-900">
                        <p class="text-xs font-semibold text-indigo-600 dark:text-indigo-400">04 • Isolated Storage</p>
                        <p class="mt-1 text-sm font-medium">Private by default</p>
                        <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">Workspace-scoped database isolation and policy-checked downloads.</p>
                    </div>
                </div>
            </main>

            <footer class="flex flex-wrap items-center justify-between gap-2 border-t border-zinc-200 pt-6 text-xs text-zinc-500 dark:border-zinc-800 dark:text-zinc-400">
                <span>&copy; {{ date('Y') }} NK Studio</span>
                <span>{{ __('Core Workspace Foundation (WP-01)') }}</span>
            </footer>
        </div>
        @fluxScripts
    </body>
</html>
