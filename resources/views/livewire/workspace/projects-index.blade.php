<div class="mx-auto flex w-full max-w-6xl flex-col gap-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-zinc-950 dark:text-white">{{ __('Projects') }}</h1>
            <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">
                {{ __('Optional folders for grouping creations and attaching a Brand Kit. Deleting a project keeps shared assets safe.') }}
            </p>
        </div>

        <flux:button variant="primary" wire:click="openCreateModal" icon="plus">
            {{ __('New Project') }}
        </flux:button>
    </div>

    @if ($this->projects->isEmpty())
        <x-studio.empty-state
            :title="__('No projects yet')"
            :description="__('Projects are completely optional — create one when you want to organize multiple creations around a single objective or Brand Kit.')"
            icon="folder"
        >
            <flux:button variant="primary" wire:click="openCreateModal">{{ __('Create Project') }}</flux:button>
        </x-studio.empty-state>
    @else
        <div class="grid gap-4 lg:grid-cols-2">
            @foreach ($this->projects as $project)
                <article class="flex flex-col justify-between rounded-2xl border border-zinc-200 bg-white p-5 shadow-2xs dark:border-zinc-800 dark:bg-zinc-900">
                    <div>
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <div class="flex items-center gap-2">
                                    <h2 class="text-base font-semibold text-zinc-950 dark:text-white">{{ $project->name }}</h2>
                                    <flux:badge size="sm" :color="$project->status->value === 'active' ? 'green' : 'zinc'">
                                        {{ ucfirst($project->status->value) }}
                                    </flux:badge>
                                </div>
                                @if ($project->brandKit)
                                    <p class="mt-1 text-xs font-medium text-indigo-600 dark:text-indigo-400">
                                        {{ __('Brand Kit:') }} {{ $project->brandKit->name }}
                                    </p>
                                @endif
                            </div>

                            <div class="flex items-center gap-1">
                                <flux:button size="xs" variant="ghost" wire:click="openEditModal({{ $project->id }})">{{ __('Edit') }}</flux:button>
                                <flux:button size="xs" variant="ghost" wire:click="deleteProject({{ $project->id }})" wire:confirm="{{ __('Delete this project? Linked assets will stay safe in My Creations.') }}">
                                    {{ __('Delete') }}
                                </flux:button>
                            </div>
                        </div>

                        @if ($project->objective)
                            <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-400">{{ $project->objective }}</p>
                        @endif

                        <!-- Linked Assets -->
                        <div class="mt-4 border-t border-zinc-100 pt-3 dark:border-zinc-800">
                            <p class="text-xs font-medium text-zinc-500 uppercase dark:text-zinc-400">
                                {{ __('Linked Assets') }} ({{ $project->assets->count() }})
                            </p>

                            <div class="mt-2 space-y-1.5">
                                @forelse ($project->assets as $asset)
                                    <div class="flex items-center justify-between gap-2 rounded-lg bg-zinc-50 px-3 py-1.5 text-xs dark:bg-zinc-800/70">
                                        <a href="{{ route('creations.show', $asset) }}" wire:navigate class="truncate font-medium text-zinc-800 hover:text-indigo-600 dark:text-zinc-200 dark:hover:text-indigo-400">
                                            {{ $asset->title }}
                                        </a>
                                        <button type="button" wire:click="unlinkAsset({{ $project->id }}, {{ $asset->id }})" class="shrink-0 text-red-600 hover:underline dark:text-red-400">
                                            {{ __('Unlink') }}
                                        </button>
                                    </div>
                                @empty
                                    <p class="text-xs text-zinc-400">{{ __('No assets linked yet.') }}</p>
                                @endforelse
                            </div>

                            @if ($this->workspaceAssets->isNotEmpty())
                                <form wire:submit="linkAsset({{ $project->id }})" class="mt-3 flex gap-2">
                                    <div class="flex-1">
                                        <flux:select wire:model="assetToLink.{{ $project->id }}" size="sm">
                                            <option value="">{{ __('Link an asset from My Creations...') }}</option>
                                            @foreach ($this->workspaceAssets as $assetOption)
                                                <option value="{{ $assetOption->id }}">{{ $assetOption->title }}</option>
                                            @endforeach
                                        </flux:select>
                                    </div>
                                    <flux:button type="submit" size="sm" variant="outline">{{ __('Link') }}</flux:button>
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
            <flux:heading size="lg">{{ $editingProjectId ? __('Edit Project') : __('Create Project') }}</flux:heading>

            <form wire:submit="saveProject" class="space-y-4">
                <flux:input wire:model="name" :label="__('Project Name')" required />

                <flux:textarea wire:model="objective" :label="__('Objective (optional)')" rows="3" :placeholder="__('Target audience, campaign goal or deliverable summary')" />

                <flux:select wire:model="brandKitId" :label="__('Brand Kit (optional)')">
                    <option value="">{{ __('None') }}</option>
                    @foreach ($this->brandKits as $kit)
                        <option value="{{ $kit->id }}">{{ $kit->name }}</option>
                    @endforeach
                </flux:select>

                @if ($editingProjectId)
                    <flux:select wire:model="status" :label="__('Status')">
                        <option value="active">{{ __('Active') }}</option>
                        <option value="archived">{{ __('Archived') }}</option>
                    </flux:select>
                @endif

                <div class="flex justify-end gap-2 pt-2">
                    <flux:button type="button" variant="ghost" wire:click="$set('showFormModal', false)">{{ __('Cancel') }}</flux:button>
                    <flux:button type="submit" variant="primary">{{ __('Save Project') }}</flux:button>
                </div>
            </form>
        </div>
    </flux:modal>
</div>
