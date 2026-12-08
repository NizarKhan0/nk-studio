<div class="mx-auto flex w-full max-w-6xl flex-col gap-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-xs font-semibold tracking-wider text-indigo-600 uppercase dark:text-indigo-400">
                {{ $this->workspace->name }}
            </p>
            <h1 class="mt-1 text-2xl font-semibold tracking-tight text-zinc-950 dark:text-white">
                {{ __('Quick Create') }}
            </h1>
            <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">
                {{ __('Capture a brief, note or reference file straight into My Creations — project setup is optional.') }}
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <flux:button variant="outline" :href="route('projects.index')" wire:navigate icon="folder">
                {{ __('Projects') }}
            </flux:button>
            <flux:button variant="outline" :href="route('brand-kits.index')" wire:navigate icon="swatch">
                {{ __('Brand Kits') }}
            </flux:button>
        </div>
    </div>

    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <x-studio.stat-card :label="__('My Creations')" :value="$this->stats['assets']" :hint="__('Versioned private assets')" icon="rectangle-stack" />
        <x-studio.stat-card :label="__('Projects')" :value="$this->stats['projects']" :hint="__('Optional containers')" icon="folder" />
        <x-studio.stat-card :label="__('Brand Kits')" :value="$this->stats['brandKits']" :hint="__('Voice & verified facts')" icon="swatch" />
        <x-studio.stat-card :label="__('AI Studios')" :value="$this->stats['enabledStudios'].' / '.count($this->studios)" :hint="__('Disabled until WP-03+ gates')" icon="sparkles" />
    </div>

    <!-- Quick Create Card -->
    <section class="rounded-2xl border border-zinc-200 bg-white p-5 shadow-2xs sm:p-6 dark:border-zinc-800 dark:bg-zinc-900">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-zinc-200 pb-4 dark:border-zinc-800">
            <div class="inline-flex rounded-lg bg-zinc-100 p-1 dark:bg-zinc-800" role="tablist" aria-label="{{ __('Quick Create Mode') }}">
                <button
                    type="button"
                    role="tab"
                    aria-selected="{{ $quickTab === 'manual' ? 'true' : 'false' }}"
                    wire:click="$set('quickTab', 'manual')"
                    class="rounded-md px-3.5 py-1.5 text-xs font-medium transition {{ $quickTab === 'manual' ? 'bg-white text-zinc-950 shadow-2xs dark:bg-zinc-700 dark:text-white' : 'text-zinc-600 hover:text-zinc-900 dark:text-zinc-400 dark:hover:text-zinc-200' }}"
                >
                    {{ __('Note / Creative Brief') }}
                </button>
                <button
                    type="button"
                    role="tab"
                    aria-selected="{{ $quickTab === 'upload' ? 'true' : 'false' }}"
                    wire:click="$set('quickTab', 'upload')"
                    class="rounded-md px-3.5 py-1.5 text-xs font-medium transition {{ $quickTab === 'upload' ? 'bg-white text-zinc-950 shadow-2xs dark:bg-zinc-700 dark:text-white' : 'text-zinc-600 hover:text-zinc-900 dark:text-zinc-400 dark:hover:text-zinc-200' }}"
                >
                    {{ __('Upload Reference') }}
                </button>
            </div>

            <span class="text-xs text-zinc-500 dark:text-zinc-400">
                {{ __('Auto-saves to My Creations as immutable v1') }}
            </span>
        </div>

        @if ($quickTab === 'manual')
            <form wire:submit="saveManualCreation" class="mt-5 grid gap-4">
                <div class="grid gap-4 sm:grid-cols-3">
                    <div class="sm:col-span-2">
                        <flux:input
                            wire:model="noteTitle"
                            :label="__('Title')"
                            :placeholder="__('e.g. Raya Campaign Launch Brief')"
                            required
                        />
                    </div>

                    <div>
                        <flux:select wire:model="noteType" :label="__('Type')">
                            <option value="note">{{ __('Note') }}</option>
                            <option value="brief">{{ __('Creative Brief') }}</option>
                        </flux:select>
                    </div>
                </div>

                <flux:textarea
                    wire:model="noteContent"
                    :label="__('Idea, brief or copy notes')"
                    rows="4"
                    :placeholder="__('Write in BM, English or Manglish — audience, offer, hook, key facts...')"
                    required
                />

                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div class="w-full sm:w-64">
                        <flux:select wire:model="selectedProjectId" :label="__('Project (optional)')">
                            <option value="">{{ __('No project — save to My Creations') }}</option>
                            @foreach ($this->projects as $project)
                                <option value="{{ $project->id }}">{{ $project->name }}</option>
                            @endforeach
                        </flux:select>
                    </div>

                    <flux:button variant="primary" type="submit" wire:loading.attr="disabled">
                        <span wire:loading.remove wire:target="saveManualCreation">{{ __('Save to My Creations') }}</span>
                        <span wire:loading wire:target="saveManualCreation">{{ __('Saving...') }}</span>
                    </flux:button>
                </div>
            </form>
        @else
            <form wire:submit="saveReferenceUpload" class="mt-5 grid gap-4">
                <div class="grid gap-4 sm:grid-cols-2">
                    <flux:input
                        wire:model="uploadTitle"
                        :label="__('Title (optional)')"
                        :placeholder="__('Defaults to sanitized filename')"
                    />

                    <flux:select wire:model="selectedProjectId" :label="__('Project (optional)')">
                        <option value="">{{ __('No project — save to My Creations') }}</option>
                        @foreach ($this->projects as $project)
                            <option value="{{ $project->id }}">{{ $project->name }}</option>
                        @endforeach
                    </flux:select>
                </div>

                <div>
                    <label for="quick-reference-file" class="mb-1.5 block text-sm font-medium text-zinc-800 dark:text-zinc-200">
                        {{ __('Reference file (PNG, JPEG, WEBP, PDF, TXT, MD • max 10 MB)') }}
                    </label>
                    <input
                        id="quick-reference-file"
                        type="file"
                        wire:model="referenceFile"
                        accept=".png,.jpg,.jpeg,.webp,.pdf,.txt,.md"
                        class="block w-full cursor-pointer rounded-lg border border-zinc-300 bg-zinc-50 px-3 py-2 text-sm text-zinc-700 file:me-3 file:rounded-md file:border-0 file:bg-indigo-600 file:px-3 file:py-1.5 file:text-xs file:font-medium file:text-white hover:file:bg-indigo-700 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-300"
                    />
                    @error('referenceFile')
                        <p class="mt-1.5 text-xs font-medium text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex justify-end">
                    <flux:button variant="primary" type="submit" wire:loading.attr="disabled">
                        <span wire:loading.remove wire:target="saveReferenceUpload">{{ __('Upload Reference') }}</span>
                        <span wire:loading wire:target="saveReferenceUpload">{{ __('Validating & Uploading...') }}</span>
                    </flux:button>
                </div>
            </form>
        @endif
    </section>

    <!-- Recent Creations -->
    <section class="flex flex-col gap-3">
        <div class="flex items-center justify-between gap-2">
            <h2 class="text-base font-semibold text-zinc-950 dark:text-white">{{ __('Recent Creations') }}</h2>
            <flux:link :href="route('creations.index')" wire:navigate class="text-xs font-medium">
                {{ __('View all in My Creations') }} &rarr;
            </flux:link>
        </div>

        @if ($this->recentAssets->isEmpty())
            <x-studio.empty-state
                :title="__('Your creative library is empty')"
                :description="__('Use Quick Create above to save a note, creative brief or reference image. Every creation is private and versioned.')"
                icon="rectangle-stack"
            />
        @else
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($this->recentAssets as $asset)
                    <a
                        href="{{ route('creations.show', $asset) }}"
                        wire:navigate
                        class="group flex flex-col justify-between rounded-xl border border-zinc-200 bg-white p-4 transition hover:border-indigo-400 hover:shadow-xs dark:border-zinc-800 dark:bg-zinc-900 dark:hover:border-indigo-500/70"
                    >
                        <div>
                            <div class="flex items-center justify-between gap-2">
                                <flux:badge size="sm" color="indigo">{{ $asset->type->label() }}</flux:badge>
                                @if ($asset->currentVersion)
                                    <span class="text-xs font-mono text-zinc-500 dark:text-zinc-400">
                                        v{{ $asset->currentVersion->version_no }} &middot; {{ $asset->currentVersion->humanSize() }}
                                    </span>
                                @endif
                            </div>
                            <h3 class="mt-2.5 truncate text-sm font-semibold text-zinc-900 group-hover:text-indigo-600 dark:text-zinc-100 dark:group-hover:text-indigo-400">
                                {{ $asset->title }}
                            </h3>
                            <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">
                                @if ($asset->projects->isNotEmpty())
                                    {{ $asset->projects->pluck('name')->join(', ') }}
                                @else
                                    {{ __('Unassigned • My Creations') }}
                                @endif
                            </p>
                        </div>

                        <div class="mt-3 flex items-center justify-between border-t border-zinc-100 pt-2.5 text-xs text-zinc-500 dark:border-zinc-800 dark:text-zinc-400">
                            <span>{{ $asset->updated_at?->diffForHumans() }}</span>
                            <span class="font-medium text-indigo-600 dark:text-indigo-400">{{ __('Open') }} &rarr;</span>
                        </div>
                    </a>
                @endforeach
            </div>
        @endif
    </section>

    <!-- AI Studios Progressive Roadmap (Disabled in WP-01) -->
    <section class="flex flex-col gap-3">
        <div class="flex items-center justify-between gap-2">
            <h2 class="text-base font-semibold text-zinc-950 dark:text-white">{{ __('AI Studios') }}</h2>
            <span class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('Backend-gated via config/features.php') }}</span>
        </div>

        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($this->studios as $studioKey => $studio)
                <div class="flex flex-col justify-between rounded-xl border border-zinc-200/80 bg-white/70 p-4 dark:border-zinc-800 dark:bg-zinc-900/50 {{ $studio['enabled'] ? '' : 'opacity-75' }}">
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">{{ $studio['name'] }}</span>
                            <flux:badge size="sm" :color="$studio['enabled'] ? 'green' : 'zinc'">
                                {{ $studio['enabled'] ? __('Enabled') : $studio['target_wp'] }}
                            </flux:badge>
                        </div>
                        <p class="mt-1.5 text-xs leading-relaxed text-zinc-500 dark:text-zinc-400">{{ $studio['summary'] }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </section>
</div>
