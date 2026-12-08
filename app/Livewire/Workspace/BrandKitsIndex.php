<?php

namespace App\Livewire\Workspace;

use App\Models\Asset;
use App\Models\BrandKit;
use App\Models\User;
use App\Models\Workspace;
use App\Services\AssetService;
use App\Services\BrandKitService;
use App\Services\WorkspaceService;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Brand Kits')]
class BrandKitsIndex extends Component
{
    public bool $showFormModal = false;

    public ?int $editingBrandKitId = null;

    public string $name = '';

    public string $tagline = '';

    public string $audience = '';

    public string $primaryColor = '';

    public string $tone = '';

    public string $languages = 'BM, English';

    public string $factsText = '';

    /** @var array<int, string|int|null> */
    public array $assetToLink = [];

    public function openCreateModal(): void
    {
        $this->resetValidation();
        $this->reset(['editingBrandKitId', 'name', 'tagline', 'audience', 'primaryColor', 'tone', 'factsText']);
        $this->languages = 'BM, English';
        $this->showFormModal = true;
    }

    public function openEditModal(int $brandKitId): void
    {
        /** @var User $user */
        $user = Auth::user();
        $brandKit = BrandKit::query()->findOrFail($brandKitId);
        Gate::forUser($user)->authorize('update', $brandKit);

        $identity = $brandKit->identity ?? [];
        $voice = $brandKit->voice ?? [];
        $facts = $brandKit->facts ?? [];

        $this->resetValidation();
        $this->editingBrandKitId = $brandKit->id;
        $this->name = $brandKit->name;
        $this->tagline = is_string($identity['tagline'] ?? null) ? $identity['tagline'] : '';
        $this->audience = is_string($identity['audience'] ?? null) ? $identity['audience'] : '';
        $this->primaryColor = is_string($identity['primary_color'] ?? null) ? $identity['primary_color'] : '';
        $this->tone = is_string($voice['tone'] ?? null) ? $voice['tone'] : '';
        $this->languages = is_string($voice['languages'] ?? null) ? $voice['languages'] : '';
        $this->factsText = implode("\n", $facts);
        $this->showFormModal = true;
    }

    public function saveBrandKit(WorkspaceService $workspaces, BrandKitService $brandKits): void
    {
        /** @var User $user */
        $user = Auth::user();
        $workspace = $workspaces->activeFor($user);

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:120'],
            'tagline' => ['nullable', 'string', 'max:240'],
            'audience' => ['nullable', 'string', 'max:240'],
            'primaryColor' => ['nullable', 'string', 'max:32'],
            'tone' => ['nullable', 'string', 'max:240'],
            'languages' => ['nullable', 'string', 'max:120'],
            'factsText' => ['nullable', 'string', 'max:5000'],
        ]);

        $identity = [
            'tagline' => trim((string) ($validated['tagline'] ?? '')),
            'audience' => trim((string) ($validated['audience'] ?? '')),
            'primary_color' => trim((string) ($validated['primaryColor'] ?? '')),
        ];

        $voice = [
            'tone' => trim((string) ($validated['tone'] ?? '')),
            'languages' => trim((string) ($validated['languages'] ?? '')),
        ];

        $facts = array_values(array_filter(
            array_map('trim', preg_split('/\r\n|\r|\n/', (string) ($validated['factsText'] ?? '')) ?: []),
            fn (string $line): bool => $line !== '',
        ));

        if ($this->editingBrandKitId !== null) {
            $brandKit = BrandKit::query()->findOrFail($this->editingBrandKitId);
            Gate::forUser($user)->authorize('update', $brandKit);

            $brandKits->update($brandKit, (string) $validated['name'], $identity, $voice, $facts, $user);
            Flux::toast(variant: 'success', text: __('Brand Kit updated.'));
        } else {
            Gate::forUser($user)->authorize('create', BrandKit::class);

            $brandKits->create($workspace, (string) $validated['name'], $identity, $voice, $facts, $user);
            Flux::toast(variant: 'success', text: __('Brand Kit created.'));
        }

        $this->reset(['showFormModal', 'editingBrandKitId', 'name', 'tagline', 'audience', 'primaryColor', 'tone', 'factsText']);
        $this->languages = 'BM, English';
    }

    public function deleteBrandKit(int $brandKitId, BrandKitService $brandKits): void
    {
        /** @var User $user */
        $user = Auth::user();
        $brandKit = BrandKit::query()->findOrFail($brandKitId);
        Gate::forUser($user)->authorize('delete', $brandKit);

        $brandKits->delete($brandKit, $user);

        Flux::toast(variant: 'success', text: __('Brand Kit deleted. Linked projects and assets were preserved.'));
    }

    public function linkAsset(int $brandKitId, AssetService $assets): void
    {
        /** @var User $user */
        $user = Auth::user();
        $brandKit = BrandKit::query()->findOrFail($brandKitId);
        Gate::forUser($user)->authorize('update', $brandKit);

        $assetId = $this->assetToLink[$brandKitId] ?? null;

        if (! is_numeric($assetId)) {
            return;
        }

        $asset = Asset::query()->find((int) $assetId);

        if ($asset === null || $asset->workspace_id !== $brandKit->workspace_id) {
            Flux::toast(variant: 'danger', text: __('Asset does not belong to your workspace.'));

            return;
        }

        Gate::forUser($user)->authorize('view', $asset);
        $assets->linkToBrandKit($brandKit, $asset, $user, 'brand_reference');
        unset($this->assetToLink[$brandKitId]);

        Flux::toast(variant: 'success', text: __('Reference asset linked to Brand Kit.'));
    }

    public function unlinkAsset(int $brandKitId, int $assetId, AssetService $assets): void
    {
        /** @var User $user */
        $user = Auth::user();
        $brandKit = BrandKit::query()->findOrFail($brandKitId);
        $asset = Asset::query()->findOrFail($assetId);

        Gate::forUser($user)->authorize('update', $brandKit);
        Gate::forUser($user)->authorize('view', $asset);

        $assets->unlinkFromBrandKit($brandKit, $asset, $user);

        Flux::toast(variant: 'success', text: __('Reference asset unlinked.'));
    }

    #[Computed]
    public function workspace(): Workspace
    {
        /** @var User $user */
        $user = Auth::user();

        return app(WorkspaceService::class)->activeFor($user);
    }

    /**
     * @return Collection<int, BrandKit>
     */
    #[Computed]
    public function brandKits(): Collection
    {
        return $this->workspace()->brandKits()
            ->with(['assets', 'projects'])
            ->orderByDesc('updated_at')
            ->get();
    }

    /**
     * @return Collection<int, Asset>
     */
    #[Computed]
    public function workspaceAssets(): Collection
    {
        return $this->workspace()->assets()->orderBy('title')->get();
    }
}
