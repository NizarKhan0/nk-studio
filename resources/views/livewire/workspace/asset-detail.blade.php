<div class="mx-auto flex w-full max-w-6xl flex-col gap-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div class="flex items-center gap-3">
            <flux:button variant="ghost" :href="route('creations.index')" wire:navigate icon="arrow-left" size="sm">
                {{ __('My Creations') }}
            </flux:button>
            <flux:badge color="indigo">{{ $asset->type->label() }}</flux:badge>
            @if ($asset->currentVersion)
                <span class="font-mono text-xs text-zinc-500 dark:text-zinc-400">
                    v{{ $asset->currentVersion->version_no }} &middot; {{ $asset->currentVersion->mime_type }}
                </span>
            @endif
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if ($asset->currentVersion)
                <flux:button
                    variant="outline"
                    :href="route('assets.download', ['asset' => $asset, 'version' => $asset->currentVersion])"
                    icon="arrow-down-tray"
                >
                    {{ __('Download v'.$asset->currentVersion->version_no) }}
                </flux:button>
            @endif

            <flux:button variant="danger" wire:click="$set('confirmingDelete', true)" icon="trash">
                {{ __('Delete') }}
            </flux:button>
        </div>
    </div>

    @error('delete')
        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-900 dark:bg-red-950/60 dark:text-red-300">
            {{ $message }}
        </div>
    @enderror

    <div class="grid gap-6 lg:grid-cols-12">
        <!-- Main preview & revision panel -->
        <div class="space-y-6 lg:col-span-8">
            <section class="rounded-2xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-900">
                <form wire:submit="updateTitle" class="flex flex-wrap items-end gap-3">
                    <div class="flex-1">
                        <flux:input wire:model="title" :label="__('Asset Title')" required />
                    </div>
                    <flux:button type="submit" variant="outline">{{ __('Rename') }}</flux:button>
                </form>

                <div class="mt-5">
                    @if ($asset->currentVersion && $asset->currentVersion->isRasterImage())
                        <div class="overflow-hidden rounded-xl border border-zinc-200 bg-zinc-100 dark:border-zinc-800 dark:bg-zinc-950">
                            <img
                                src="{{ route('assets.preview', ['asset' => $asset, 'version' => $asset->currentVersion]) }}"
                                alt="{{ $asset->title }}"
                                class="mx-auto max-h-[480px] object-contain"
                            />
                        </div>
                    @elseif ($asset->currentVersion && $asset->currentVersion->isPlainText())
                        <div class="rounded-xl border border-zinc-200 bg-zinc-50 p-4 dark:border-zinc-800 dark:bg-zinc-950">
                            <p class="mb-2 text-xs font-medium text-zinc-500 uppercase dark:text-zinc-400">
                                {{ __('Current Version Preview (v'.$asset->currentVersion->version_no.')') }}
                            </p>
                            <pre class="max-h-96 overflow-auto whitespace-pre-wrap font-sans text-sm leading-relaxed text-zinc-800 dark:text-zinc-200">{{ $this->currentTextContent }}</pre>
                        </div>
                    @elseif ($asset->currentVersion)
                        <div class="rounded-xl border border-zinc-200 bg-zinc-50 p-5 text-sm dark:border-zinc-800 dark:bg-zinc-950">
                            <p class="font-medium text-zinc-900 dark:text-zinc-100">{{ $asset->currentVersion->original_filename }}</p>
                            <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">
                                {{ $asset->currentVersion->mime_type }} &middot; {{ $asset->currentVersion->humanSize() }} &middot; SHA-256: {{ substr($asset->currentVersion->checksum_sha256, 0, 16) }}&hellip;
                            </p>
                        </div>
                    @endif
                </div>
            </section>

            <!-- Save new immutable version -->
            <section class="rounded-2xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-900">
                <h2 class="text-sm font-semibold text-zinc-950 dark:text-white">{{ __('Create New Version') }}</h2>
                <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">
                    {{ __('Originals are immutable. Saving creates a new version while preserving every previous snapshot.') }}
                </p>

                @if ($asset->currentVersion && $asset->currentVersion->isPlainText())
                    <form wire:submit="saveTextVersion" class="mt-4 space-y-3">
                        <flux:textarea wire:model="revisionContent" rows="6" :label="__('Updated content')" required />
                        <div class="flex justify-end">
                            <flux:button type="submit" variant="primary">{{ __('Save as New Version') }}</flux:button>
                        </div>
                    </form>
                @else
                    <form wire:submit="uploadNewVersion" class="mt-4 space-y-3">
                        <input
                            type="file"
                            wire:model="revisionFile"
                            accept=".png,.jpg,.jpeg,.webp,.pdf,.txt,.md"
                            class="block w-full cursor-pointer rounded-lg border border-zinc-300 bg-zinc-50 px-3 py-2 text-sm text-zinc-700 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-300"
                        />
                        @error('revisionFile')
                            <p class="text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                        @enderror
                        <div class="flex justify-end">
                            <flux:button type="submit" variant="primary">{{ __('Upload New Version') }}</flux:button>
                        </div>
                    </form>
                @endif
            </section>
        </div>

        <!-- Sidebar: Versions & Links -->
        <div class="space-y-6 lg:col-span-4">
            <section class="rounded-2xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-900">
                <h2 class="text-sm font-semibold text-zinc-950 dark:text-white">{{ __('Version History') }}</h2>
                <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">{{ __('Restore switches the active version with zero AI cost.') }}</p>

                <ul class="mt-4 space-y-2.5">
                    @foreach ($asset->versions as $version)
                        @php $isCurrent = $asset->current_version_id === $version->id; @endphp
                        <li class="rounded-xl border p-3 {{ $isCurrent ? 'border-indigo-300 bg-indigo-50/50 dark:border-indigo-700 dark:bg-indigo-950/30' : 'border-zinc-200 dark:border-zinc-800' }}">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-mono text-xs font-semibold text-zinc-900 dark:text-zinc-100">
                                    v{{ $version->version_no }}
                                </span>
                                @if ($isCurrent)
                                    <flux:badge size="sm" color="indigo">{{ __('Current') }}</flux:badge>
                                @else
                                    <flux:button size="xs" variant="outline" wire:click="restoreVersion({{ $version->id }})">
                                        {{ __('Restore') }}
                                    </flux:button>
                                @endif
                            </div>
                            <p class="mt-1 truncate text-xs text-zinc-500 dark:text-zinc-400">
                                {{ $version->humanSize() }} &middot; {{ $version->created_at->diffForHumans() }}
                            </p>
                            <div class="mt-2 flex items-center justify-between text-[11px] text-zinc-400">
                                <span class="font-mono">{{ substr($version->checksum_sha256, 0, 10) }}</span>
                                <a href="{{ route('assets.download', ['asset' => $asset, 'version' => $version]) }}" class="font-medium text-indigo-600 hover:underline dark:text-indigo-400">
                                    {{ __('Download') }}
                                </a>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </section>

            <section class="rounded-2xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-900">
                <h2 class="text-sm font-semibold text-zinc-950 dark:text-white">{{ __('Linked Projects') }}</h2>
                <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">{{ __('Unlinking never deletes this asset.') }}</p>

                <div class="mt-3 space-y-2">
                    @forelse ($asset->projects as $project)
                        <div class="flex items-center justify-between rounded-lg bg-zinc-50 px-3 py-2 text-xs dark:bg-zinc-800/70">
                            <span class="truncate font-medium">{{ $project->name }}</span>
                            <button type="button" wire:click="unlinkFromProject({{ $project->id }})" class="text-red-600 hover:underline dark:text-red-400">
                                {{ __('Unlink') }}
                            </button>
                        </div>
                    @empty
                        <p class="text-xs text-zinc-400">{{ __('Not linked to any project.') }}</p>
                    @endforelse
                </div>

                @if ($this->availableProjects->isNotEmpty())
                    <form wire:submit="linkToProject" class="mt-3 flex gap-2">
                        <div class="flex-1">
                            <flux:select wire:model="linkProjectId" size="sm">
                                <option value="">{{ __('Select project...') }}</option>
                                @foreach ($this->availableProjects as $project)
                                    <option value="{{ $project->id }}">{{ $project->name }}</option>
                                @endforeach
                            </flux:select>
                        </div>
                        <flux:button type="submit" size="sm" variant="outline">{{ __('Link') }}</flux:button>
                    </form>
                @endif

                <flux:separator class="my-4" />

                <h3 class="text-sm font-semibold text-zinc-950 dark:text-white">{{ __('Linked Brand Kits') }}</h3>
                <div class="mt-3 space-y-2">
                    @forelse ($asset->brandKits as $kit)
                        <div class="flex items-center justify-between rounded-lg bg-zinc-50 px-3 py-2 text-xs dark:bg-zinc-800/70">
                            <span class="truncate font-medium">{{ $kit->name }}</span>
                            <button type="button" wire:click="unlinkFromBrandKit({{ $kit->id }})" class="text-red-600 hover:underline dark:text-red-400">
                                {{ __('Unlink') }}
                            </button>
                        </div>
                    @empty
                        <p class="text-xs text-zinc-400">{{ __('Not linked to any Brand Kit.') }}</p>
                    @endforelse
                </div>

                @if ($this->availableBrandKits->isNotEmpty())
                    <form wire:submit="linkToBrandKit" class="mt-3 flex gap-2">
                        <div class="flex-1">
                            <flux:select wire:model="linkBrandKitId" size="sm">
                                <option value="">{{ __('Select Brand Kit...') }}</option>
                                @foreach ($this->availableBrandKits as $kit)
                                    <option value="{{ $kit->id }}">{{ $kit->name }}</option>
                                @endforeach
                            </flux:select>
                        </div>
                        <flux:button type="submit" size="sm" variant="outline">{{ __('Link') }}</flux:button>
                    </form>
                @endif
            </section>
        </div>
    </div>

    <!-- Confirm Deletion Modal -->
    <flux:modal wire:model.self="confirmingDelete" class="max-w-md">
        <div class="space-y-4">
            <flux:heading size="lg">{{ __('Delete Asset?') }}</flux:heading>
            <flux:text>
                {{ __('This permanently removes the asset and all its versions from private storage. Assets still linked to a project or Brand Kit cannot be deleted until unlinked.') }}
            </flux:text>
            <div class="flex justify-end gap-2">
                <flux:button variant="ghost" wire:click="$set('confirmingDelete', false)">{{ __('Cancel') }}</flux:button>
                <flux:button variant="danger" wire:click="deleteAsset">{{ __('Confirm Delete') }}</flux:button>
            </div>
        </div>
    </flux:modal>
</div>
