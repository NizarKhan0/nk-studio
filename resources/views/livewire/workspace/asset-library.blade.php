<div class="mx-auto flex w-full max-w-6xl flex-col gap-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-zinc-950 dark:text-white">{{ __('My Creations') }}</h1>
            <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">
                {{ __('Private versioned notes, briefs and reference files owned exclusively by your workspace.') }}
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <flux:button variant="outline" wire:click="openCreateModal('upload')" icon="arrow-up-tray">
                {{ __('Upload Reference') }}
            </flux:button>
            <flux:button variant="primary" wire:click="openCreateModal('manual')" icon="plus">
                {{ __('New Note / Brief') }}
            </flux:button>
        </div>
    </div>

    <!-- Filters -->
    <div class="grid gap-3 rounded-xl border border-zinc-200 bg-white p-4 sm:grid-cols-3 dark:border-zinc-800 dark:bg-zinc-900">
        <flux:input wire:model.live.debounce.250ms="search" :placeholder="__('Search creations by title...')" icon="magnifying-glass" />

        <flux:select wire:model.live="typeFilter">
            <option value="all">{{ __('All types') }}</option>
            <option value="note">{{ __('Notes') }}</option>
            <option value="brief">{{ __('Creative Briefs') }}</option>
            <option value="image">{{ __('Images') }}</option>
            <option value="document">{{ __('Documents (PDF)') }}</option>
            <option value="reference">{{ __('Text References') }}</option>
        </flux:select>

        <flux:select wire:model.live="projectFilter">
            <option value="all">{{ __('All projects') }}</option>
            <option value="unassigned">{{ __('Unassigned only') }}</option>
            @foreach ($this->projects as $project)
                <option value="{{ $project->id }}">{{ $project->name }}</option>
            @endforeach
        </flux:select>
    </div>

    @if ($this->assets->isEmpty())
        <x-studio.empty-state
            :title="__('No creations match your filters')"
            :description="__('Create a note or upload a reference file to start building your private creative library.')"
            icon="rectangle-stack"
        >
            <flux:button variant="primary" wire:click="openCreateModal('manual')">
                {{ __('Create First Note / Brief') }}
            </flux:button>
        </x-studio.empty-state>
    @else
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($this->assets as $asset)
                <article class="flex flex-col justify-between overflow-hidden rounded-xl border border-zinc-200 bg-white shadow-2xs transition hover:border-indigo-400 dark:border-zinc-800 dark:bg-zinc-900 dark:hover:border-indigo-500/70">
                    @if ($asset->currentVersion && $asset->currentVersion->isRasterImage())
                        <a href="{{ route('creations.show', $asset) }}" wire:navigate class="block aspect-video w-full overflow-hidden bg-zinc-100 dark:bg-zinc-950">
                            <img
                                src="{{ route('assets.preview', ['asset' => $asset, 'version' => $asset->currentVersion]) }}"
                                alt="{{ $asset->title }}"
                                class="h-full w-full object-cover"
                                loading="lazy"
                            />
                        </a>
                    @endif

                    <div class="flex flex-1 flex-col justify-between p-4">
                        <div>
                            <div class="flex items-center justify-between gap-2">
                                <flux:badge size="sm" color="indigo">{{ $asset->type->label() }}</flux:badge>
                                @if ($asset->currentVersion)
                                    <span class="font-mono text-xs text-zinc-500 dark:text-zinc-400">
                                        v{{ $asset->currentVersion->version_no }} &middot; {{ $asset->currentVersion->humanSize() }}
                                    </span>
                                @endif
                            </div>

                            <a href="{{ route('creations.show', $asset) }}" wire:navigate class="mt-2.5 block truncate text-sm font-semibold text-zinc-900 hover:text-indigo-600 dark:text-zinc-100 dark:hover:text-indigo-400">
                                {{ $asset->title }}
                            </a>

                            <div class="mt-2 flex flex-wrap gap-1">
                                @forelse ($asset->projects as $project)
                                    <span class="rounded bg-zinc-100 px-2 py-0.5 text-[11px] text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300">
                                        {{ $project->name }}
                                    </span>
                                @empty
                                    <span class="text-xs text-zinc-400 dark:text-zinc-500">{{ __('My Creations') }}</span>
                                @endforelse
                            </div>
                        </div>

                        <div class="mt-4 flex items-center justify-between gap-2 border-t border-zinc-100 pt-3 dark:border-zinc-800">
                            <a href="{{ route('creations.show', $asset) }}" wire:navigate class="text-xs font-medium text-indigo-600 hover:underline dark:text-indigo-400">
                                {{ __('Versions & Details') }}
                            </a>
                            @if ($asset->currentVersion)
                                <a href="{{ route('assets.download', ['asset' => $asset, 'version' => $asset->currentVersion]) }}" class="text-xs text-zinc-500 hover:text-zinc-900 dark:text-zinc-400 dark:hover:text-zinc-200">
                                    {{ __('Download') }}
                                </a>
                            @endif
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    @endif

    <!-- Create / Upload Modal -->
    <flux:modal wire:model.self="showCreateModal" class="max-w-lg">
        <div class="space-y-5">
            <div>
                <flux:heading size="lg">
                    {{ $createMode === 'manual' ? __('New Note or Creative Brief') : __('Upload Private Reference') }}
                </flux:heading>
                <flux:text class="mt-1">
                    {{ __('Saved privately in My Creations as immutable v1.') }}
                </flux:text>
            </div>

            <form wire:submit="saveCreation" class="space-y-4">
                @if ($createMode === 'manual')
                    <flux:input wire:model="title" :label="__('Title')" required />

                    <flux:select wire:model="noteType" :label="__('Type')">
                        <option value="note">{{ __('Note') }}</option>
                        <option value="brief">{{ __('Creative Brief') }}</option>
                    </flux:select>

                    <flux:textarea wire:model="content" :label="__('Content')" rows="5" required />
                @else
                    <flux:input wire:model="title" :label="__('Title (optional)')" />

                    <div>
                        <label for="modal-upload-file" class="mb-1.5 block text-sm font-medium text-zinc-800 dark:text-zinc-200">
                            {{ __('File (PNG, JPEG, WEBP, PDF, TXT, MD • max 10 MB)') }}
                        </label>
                        <input
                            id="modal-upload-file"
                            type="file"
                            wire:model="file"
                            accept=".png,.jpg,.jpeg,.webp,.pdf,.txt,.md"
                            class="block w-full cursor-pointer rounded-lg border border-zinc-300 bg-zinc-50 px-3 py-2 text-sm text-zinc-700 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-300"
                        />
                        @error('file')
                            <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                        @enderror
                    </div>
                @endif

                <flux:select wire:model="projectId" :label="__('Link to Project (optional)')">
                    <option value="">{{ __('None — keep in My Creations') }}</option>
                    @foreach ($this->projects as $project)
                        <option value="{{ $project->id }}">{{ $project->name }}</option>
                    @endforeach
                </flux:select>

                <div class="flex justify-end gap-2 pt-2">
                    <flux:button type="button" variant="ghost" wire:click="$set('showCreateModal', false)">
                        {{ __('Cancel') }}
                    </flux:button>
                    <flux:button type="submit" variant="primary">
                        {{ $createMode === 'manual' ? __('Save Creation') : __('Upload') }}
                    </flux:button>
                </div>
            </form>
        </div>
    </flux:modal>
</div>
