<?php

namespace App\Livewire\Workspace;

use App\Exceptions\AssetInUseException;
use App\Exceptions\CrossWorkspaceException;
use App\Exceptions\InvalidUploadException;
use App\Models\Asset;
use App\Models\AssetVersion;
use App\Models\BrandKit;
use App\Models\Project;
use App\Models\User;
use App\Services\AssetService;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Title('Creation Detail')]
class AssetDetail extends Component
{
    use WithFileUploads;

    public Asset $asset;

    public string $title = '';

    public string $revisionContent = '';

    public mixed $revisionFile = null;

    public ?int $linkProjectId = null;

    public ?int $linkBrandKitId = null;

    public bool $confirmingDelete = false;

    public function mount(Asset $asset, AssetService $assets): void
    {
        /** @var User $user */
        $user = Auth::user();
        Gate::forUser($user)->authorize('view', $asset);

        $this->asset = $asset->load(['currentVersion', 'versions', 'projects', 'brandKits']);
        $this->title = $asset->title;

        if ($this->asset->currentVersion !== null && $this->asset->currentVersion->isPlainText()) {
            $this->revisionContent = $assets->readTextContent($this->asset->currentVersion);
        }
    }

    public function updateTitle(): void
    {
        /** @var User $user */
        $user = Auth::user();
        Gate::forUser($user)->authorize('update', $this->asset);

        $validated = $this->validate([
            'title' => ['required', 'string', 'max:180'],
        ]);

        $this->asset->update(['title' => trim((string) $validated['title'])]);
        $this->refreshAsset();

        Flux::toast(variant: 'success', text: __('Title updated.'));
    }

    public function saveTextVersion(AssetService $assets): void
    {
        /** @var User $user */
        $user = Auth::user();
        Gate::forUser($user)->authorize('update', $this->asset);

        $validated = $this->validate([
            'revisionContent' => ['required', 'string', 'max:50000'],
        ]);

        $assets->createVersionFromText($this->asset, (string) $validated['revisionContent'], $user);
        $this->refreshAsset();

        Flux::toast(variant: 'success', text: __('Saved as a new version. Prior versions remain intact.'));
    }

    public function uploadNewVersion(AssetService $assets): void
    {
        /** @var User $user */
        $user = Auth::user();
        Gate::forUser($user)->authorize('update', $this->asset);

        $this->validate([
            'revisionFile' => ['required', 'file', 'max:10240'],
        ]);

        if (! $this->revisionFile instanceof UploadedFile) {
            $this->addError('revisionFile', __('Please choose a valid file.'));

            return;
        }

        try {
            $assets->createVersionFromUpload($this->asset, $this->revisionFile, $user);
        } catch (InvalidUploadException $e) {
            $this->addError('revisionFile', $e->getMessage());

            return;
        }

        $this->reset('revisionFile');
        $this->refreshAsset();

        Flux::toast(variant: 'success', text: __('Uploaded new immutable version.'));
    }

    public function restoreVersion(int $versionId, AssetService $assets): void
    {
        /** @var User $user */
        $user = Auth::user();
        Gate::forUser($user)->authorize('update', $this->asset);

        $version = AssetVersion::query()
            ->where('asset_id', $this->asset->id)
            ->where('workspace_id', $this->asset->workspace_id)
            ->findOrFail($versionId);

        $assets->restoreVersion($this->asset, $version, $user);
        $this->refreshAsset();

        if ($this->asset->currentVersion !== null && $this->asset->currentVersion->isPlainText()) {
            $this->revisionContent = $assets->readTextContent($this->asset->currentVersion);
        }

        Flux::toast(variant: 'success', text: __("Restored version v{$version->version_no} without modifying originals."));
    }

    public function linkToProject(AssetService $assets): void
    {
        /** @var User $user */
        $user = Auth::user();
        Gate::forUser($user)->authorize('update', $this->asset);

        if ($this->linkProjectId === null) {
            return;
        }

        $project = Project::query()->find($this->linkProjectId);

        if ($project === null || $project->workspace_id !== $this->asset->workspace_id) {
            $this->addError('linkProjectId', __('Project does not belong to your workspace.'));

            return;
        }

        Gate::forUser($user)->authorize('update', $project);

        try {
            $assets->linkToProject($project, $this->asset, $user, 'reference');
        } catch (CrossWorkspaceException $e) {
            $this->addError('linkProjectId', $e->getMessage());

            return;
        }

        $this->reset('linkProjectId');
        $this->refreshAsset();

        Flux::toast(variant: 'success', text: __('Linked to project.'));
    }

    public function unlinkFromProject(int $projectId, AssetService $assets): void
    {
        /** @var User $user */
        $user = Auth::user();
        Gate::forUser($user)->authorize('update', $this->asset);

        $project = Project::query()
            ->where('workspace_id', $this->asset->workspace_id)
            ->findOrFail($projectId);

        $assets->unlinkFromProject($project, $this->asset, $user);
        $this->refreshAsset();

        Flux::toast(variant: 'success', text: __('Unlinked from project. Asset remains in My Creations.'));
    }

    public function linkToBrandKit(AssetService $assets): void
    {
        /** @var User $user */
        $user = Auth::user();
        Gate::forUser($user)->authorize('update', $this->asset);

        if ($this->linkBrandKitId === null) {
            return;
        }

        $brandKit = BrandKit::query()->find($this->linkBrandKitId);

        if ($brandKit === null || $brandKit->workspace_id !== $this->asset->workspace_id) {
            $this->addError('linkBrandKitId', __('Brand Kit does not belong to your workspace.'));

            return;
        }

        Gate::forUser($user)->authorize('update', $brandKit);
        $assets->linkToBrandKit($brandKit, $this->asset, $user, 'reference');

        $this->reset('linkBrandKitId');
        $this->refreshAsset();

        Flux::toast(variant: 'success', text: __('Linked to Brand Kit.'));
    }

    public function unlinkFromBrandKit(int $brandKitId, AssetService $assets): void
    {
        /** @var User $user */
        $user = Auth::user();
        Gate::forUser($user)->authorize('update', $this->asset);

        $brandKit = BrandKit::query()
            ->where('workspace_id', $this->asset->workspace_id)
            ->findOrFail($brandKitId);

        $assets->unlinkFromBrandKit($brandKit, $this->asset, $user);
        $this->refreshAsset();

        Flux::toast(variant: 'success', text: __('Unlinked from Brand Kit.'));
    }

    public function deleteAsset(AssetService $assets): void
    {
        /** @var User $user */
        $user = Auth::user();
        Gate::forUser($user)->authorize('delete', $this->asset);

        try {
            $assets->deleteAsset($this->asset, $user);
        } catch (AssetInUseException $e) {
            $this->confirmingDelete = false;
            $this->addError('delete', $e->getMessage());
            Flux::toast(variant: 'danger', text: $e->getMessage());

            return;
        }

        Flux::toast(variant: 'success', text: __('Asset deleted.'));
        $this->redirect(route('creations.index'), navigate: true);
    }

    #[Computed]
    public function currentTextContent(): string
    {
        if ($this->asset->currentVersion === null || ! $this->asset->currentVersion->isPlainText()) {
            return '';
        }

        return app(AssetService::class)->readTextContent($this->asset->currentVersion);
    }

    /**
     * @return Collection<int, Project>
     */
    #[Computed]
    public function availableProjects(): Collection
    {
        $linkedIds = $this->asset->projects->pluck('id');

        return $this->asset->workspace->projects()
            ->whereNotIn('id', $linkedIds)
            ->orderBy('name')
            ->get();
    }

    /**
     * @return Collection<int, BrandKit>
     */
    #[Computed]
    public function availableBrandKits(): Collection
    {
        $linkedIds = $this->asset->brandKits->pluck('id');

        return $this->asset->workspace->brandKits()
            ->whereNotIn('id', $linkedIds)
            ->orderBy('name')
            ->get();
    }

    private function refreshAsset(): void
    {
        $this->asset = $this->asset->refresh()->load(['currentVersion', 'versions', 'projects', 'brandKits']);
    }
}
