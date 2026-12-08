<div class="mx-auto flex w-full max-w-6xl flex-col gap-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-zinc-950 dark:text-white">{{ __('Brand Kits') }}</h1>
            <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">
                {{ __('Structured identity, voice and verified brand facts (BR11) reused cleanly across projects.') }}
            </p>
        </div>

        <flux:button variant="primary" wire:click="openCreateModal" icon="plus">
            {{ __('New Brand Kit') }}
        </flux:button>
    </div>

    @if ($this->brandKits->isEmpty())
        <x-studio.empty-state
            :title="__('No Brand Kits yet')"
            :description="__('Add your brand voice, audience, primary color and verified product facts once so you never repeat them.')"
            icon="swatch"
        >
            <flux:button variant="primary" wire:click="openCreateModal">{{ __('Create Brand Kit') }}</flux:button>
        </x-studio.empty-state>
    @else
        <div class="grid gap-4 lg:grid-cols-2">
            @foreach ($this->brandKits as $kit)
                @php
                    $identity = $kit->identity ?? [];
                    $voice = $kit->voice ?? [];
                    $facts = $kit->facts ?? [];
                @endphp
                <article class="flex flex-col justify-between rounded-2xl border border-zinc-200 bg-white p-5 shadow-2xs dark:border-zinc-800 dark:bg-zinc-900">
                    <div>
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <h2 class="text-base font-semibold text-zinc-950 dark:text-white">{{ $kit->name }}</h2>
                                @if (! empty($identity['tagline']))
                                    <p class="mt-0.5 text-xs text-zinc-500 dark:text-zinc-400">{{ $identity['tagline'] }}</p>
                                @endif
                            </div>

                            <div class="flex items-center gap-1">
                                <flux:button size="xs" variant="ghost" wire:click="openEditModal({{ $kit->id }})">{{ __('Edit') }}</flux:button>
                                <flux:button size="xs" variant="ghost" wire:click="deleteBrandKit({{ $kit->id }})" wire:confirm="{{ __('Delete this Brand Kit? Linked projects and shared assets will be preserved.') }}">
                                    {{ __('Delete') }}
                                </flux:button>
                            </div>
                        </div>

                        <dl class="mt-4 grid gap-2 text-xs sm:grid-cols-2">
                            @if (! empty($identity['audience']))
                                <div class="rounded-lg bg-zinc-50 p-2.5 dark:bg-zinc-800/60">
                                    <dt class="font-medium text-zinc-500 dark:text-zinc-400">{{ __('Audience') }}</dt>
                                    <dd class="mt-0.5 text-zinc-900 dark:text-zinc-100">{{ $identity['audience'] }}</dd>
                                </div>
                            @endif
                            @if (! empty($voice['tone']))
                                <div class="rounded-lg bg-zinc-50 p-2.5 dark:bg-zinc-800/60">
                                    <dt class="font-medium text-zinc-500 dark:text-zinc-400">{{ __('Tone & Languages') }}</dt>
                                    <dd class="mt-0.5 text-zinc-900 dark:text-zinc-100">{{ $voice['tone'] }} {{ ! empty($voice['languages']) ? '('.$voice['languages'].')' : '' }}</dd>
                                </div>
                            @endif
                        </dl>

                        @if (! empty($facts))
                            <div class="mt-3">
                                <p class="text-xs font-medium text-zinc-500 uppercase dark:text-zinc-400">{{ __('Verified Brand Facts') }}</p>
                                <ul class="mt-1.5 list-disc space-y-1 ps-4 text-xs text-zinc-700 dark:text-zinc-300">
                                    @foreach ($facts as $fact)
                                        <li>{{ $fact }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <!-- Brand Reference Assets -->
                        <div class="mt-4 border-t border-zinc-100 pt-3 dark:border-zinc-800">
                            <p class="text-xs font-medium text-zinc-500 uppercase dark:text-zinc-400">
                                {{ __('Reference Assets') }} ({{ $kit->assets->count() }})
                            </p>

                            <div class="mt-2 space-y-1.5">
                                @forelse ($kit->assets as $asset)
                                    <div class="flex items-center justify-between gap-2 rounded-lg bg-zinc-50 px-3 py-1.5 text-xs dark:bg-zinc-800/70">
                                        <a href="{{ route('creations.show', $asset) }}" wire:navigate class="truncate font-medium text-zinc-800 hover:text-indigo-600 dark:text-zinc-200 dark:hover:text-indigo-400">
                                            {{ $asset->title }}
                                        </a>
                                        <button type="button" wire:click="unlinkAsset({{ $kit->id }}, {{ $asset->id }})" class="shrink-0 text-red-600 hover:underline dark:text-red-400">
                                            {{ __('Unlink') }}
                                        </button>
                                    </div>
                                @empty
                                    <p class="text-xs text-zinc-400">{{ __('No reference assets linked.') }}</p>
                                @endforelse
                            </div>

                            @if ($this->workspaceAssets->isNotEmpty())
                                <form wire:submit="linkAsset({{ $kit->id }})" class="mt-3 flex gap-2">
                                    <div class="flex-1">
                                        <flux:select wire:model="assetToLink.{{ $kit->id }}" size="sm">
                                            <option value="">{{ __('Attach reference asset...') }}</option>
                                            @foreach ($this->workspaceAssets as $assetOption)
                                                <option value="{{ $assetOption->id }}">{{ $assetOption->title }}</option>
                                            @endforeach
                                        </flux:select>
                                    </div>
                                    <flux:button type="submit" size="sm" variant="outline">{{ __('Attach') }}</flux:button>
                                </form>
                            @endif
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    @endif

    <flux:modal wire:model.self="showFormModal" class="max-w-lg">
        <div class="space-y-5">
            <flux:heading size="lg">{{ $editingBrandKitId ? __('Edit Brand Kit') : __('Create Brand Kit') }}</flux:heading>

            <form wire:submit="saveBrandKit" class="space-y-4">
                <flux:input wire:model="name" :label="__('Brand Name')" required />

                <div class="grid gap-3 sm:grid-cols-2">
                    <flux:input wire:model="tagline" :label="__('Tagline')" />
                    <flux:input wire:model="primaryColor" :label="__('Primary Color')" placeholder="#4F46E5" />
                </div>

                <flux:input wire:model="audience" :label="__('Target Audience')" :placeholder="__('e.g. Malaysian SME founders & creators')" />

                <div class="grid gap-3 sm:grid-cols-2">
                    <flux:input wire:model="tone" :label="__('Voice & Tone')" :placeholder="__('Confident, warm, practical')" />
                    <flux:input wire:model="languages" :label="__('Preferred Languages')" />
                </div>

                <flux:textarea
                    wire:model="factsText"
                    :label="__('Verified Brand Facts (one per line)')"
                    rows="4"
                    :placeholder="__('HALAL certified by JAKIM&#10;Ships nationwide within 48 hours')"
                />

                <div class="flex justify-end gap-2 pt-2">
                    <flux:button type="button" variant="ghost" wire:click="$set('showFormModal', false)">{{ __('Cancel') }}</flux:button>
                    <flux:button type="submit" variant="primary">{{ __('Save Brand Kit') }}</flux:button>
                </div>
            </form>
        </div>
    </flux:modal>
</div>
