<?php

namespace App\Livewire\Workspace;

use App\Enums\ProjectStatus;
use App\Exceptions\CrossWorkspaceException;
use App\Models\Asset;
use App\Models\BrandKit;
use App\Models\Project;
use App\Models\User;
use App\Models\Workspace;
use App\Services\AssetService;
use App\Services\ProjectService;
use App\Services\WorkspaceService;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Projects')]
class ProjectsIndex extends Component
{
    public bool $showFormModal = false;

    public ?int $editingProjectId = null;

    public string $name = '';

    public string $objective = '';

    public ?int $brandKitId = null;

    public string $status = 'active';

    /** @var array<int, string|int|null> */
    public array $assetToLink = [];

    public function openCreateModal(): void
    {
        $this->resetValidation();
        $this->reset(['editingProjectId', 'name', 'objective', 'brandKitId']);
        $this->status = ProjectStatus::Active->value;
        $this->showFormModal = true;
    }

    public function openEditModal(int $projectId): void
    {
        /** @var User $user */
        $user = Auth::user();
        $project = Project::query()->findOrFail($projectId);
        Gate::forUser($user)->authorize('update', $project);

        $this->resetValidation();
        $this->editingProjectId = $project->id;
        $this->name = $project->name;
        $this->objective = $project->objective ?? '';
        $this->brandKitId = $project->brand_kit_id;
        $this->status = $project->status->value;
        $this->showFormModal = true;
    }

    public function saveProject(WorkspaceService $workspaces, ProjectService $projects): void
    {
        /** @var User $user */
        $user = Auth::user();
        $workspace = $workspaces->activeFor($user);

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:140'],
            'objective' => ['nullable', 'string', 'max:2000'],
            'brandKitId' => ['nullable', 'integer'],
            'status' => ['required', 'in:active,archived'],
        ]);

        $brandKit = null;

        if ($validated['brandKitId'] !== null) {
            $brandKit = BrandKit::query()->find((int) $validated['brandKitId']);

            if ($brandKit === null || $brandKit->workspace_id !== $workspace->id) {
                $this->addError('brandKitId', __('Selected Brand Kit does not belong to your workspace.'));

                return;
            }
        }

        try {
            if ($this->editingProjectId !== null) {
                $project = Project::query()->findOrFail($this->editingProjectId);
                Gate::forUser($user)->authorize('update', $project);

                $projects->update(
                    $project,
                    (string) $validated['name'],
                    $validated['objective'] !== null ? (string) $validated['objective'] : null,
                    $brandKit,
                    ProjectStatus::from((string) $validated['status']),
                    $user,
                );
                Flux::toast(variant: 'success', text: __('Project updated.'));
            } else {
                Gate::forUser($user)->authorize('create', Project::class);

                $projects->create(
                    $workspace,
                    (string) $validated['name'],
                    $validated['objective'] !== null ? (string) $validated['objective'] : null,
                    $brandKit,
                    $user,
                );
                Flux::toast(variant: 'success', text: __('Project created.'));
            }
        } catch (CrossWorkspaceException $e) {
            $this->addError('brandKitId', $e->getMessage());

            return;
        }

        $this->reset(['showFormModal', 'editingProjectId', 'name', 'objective', 'brandKitId']);
        $this->status = ProjectStatus::Active->value;
    }

    public function deleteProject(int $projectId, ProjectService $projects): void
    {
        /** @var User $user */
        $user = Auth::user();
        $project = Project::query()->findOrFail($projectId);
        Gate::forUser($user)->authorize('delete', $project);

        $projects->delete($project, $user);

        Flux::toast(variant: 'success', text: __('Project deleted. Shared assets remain in My Creations.'));
    }

    public function linkAsset(int $projectId, AssetService $assets): void
    {
        /** @var User $user */
        $user = Auth::user();
        $project = Project::query()->findOrFail($projectId);
        Gate::forUser($user)->authorize('update', $project);

        $assetId = $this->assetToLink[$projectId] ?? null;

        if (! is_numeric($assetId)) {
            return;
        }

        $asset = Asset::query()->find((int) $assetId);

        if ($asset === null || $asset->workspace_id !== $project->workspace_id) {
            Flux::toast(variant: 'danger', text: __('Asset does not belong to your workspace.'));

            return;
        }

        Gate::forUser($user)->authorize('view', $asset);
        $assets->linkToProject($project, $asset, $user, 'reference');
        unset($this->assetToLink[$projectId]);

        Flux::toast(variant: 'success', text: __('Asset linked to project.'));
    }

    public function unlinkAsset(int $projectId, int $assetId, AssetService $assets): void
    {
        /** @var User $user */
        $user = Auth::user();
        $project = Project::query()->findOrFail($projectId);
        $asset = Asset::query()->findOrFail($assetId);

        Gate::forUser($user)->authorize('update', $project);
        Gate::forUser($user)->authorize('view', $asset);

        $assets->unlinkFromProject($project, $asset, $user);

        Flux::toast(variant: 'success', text: __('Asset unlinked. Original remains safe in My Creations.'));
    }

    #[Computed]
    public function workspace(): Workspace
    {
        /** @var User $user */
        $user = Auth::user();

        return app(WorkspaceService::class)->activeFor($user);
    }

    /**
     * @return Collection<int, Project>
     */
    #[Computed]
    public function projects(): Collection
    {
        return $this->workspace()->projects()
            ->with(['brandKit', 'assets.currentVersion'])
            ->orderByDesc('updated_at')
            ->get();
    }

    /**
     * @return Collection<int, BrandKit>
     */
    #[Computed]
    public function brandKits(): Collection
    {
        return $this->workspace()->brandKits()->orderBy('name')->get();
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
