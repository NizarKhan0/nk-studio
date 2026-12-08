<?php

namespace App\Livewire\Workspace;

use App\Data\AssetMeta;
use App\Data\ManualAssetData;
use App\Enums\AssetType;
use App\Exceptions\CrossWorkspaceException;
use App\Exceptions\InvalidUploadException;
use App\Models\Asset;
use App\Models\Project;
use App\Models\User;
use App\Models\Workspace;
use App\Services\AssetService;
use App\Services\WorkspaceService;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Title('My Creations')]
class AssetLibrary extends Component
{
    use WithFileUploads;

    public string $search = '';

    public string $typeFilter = 'all';

    public string $projectFilter = 'all';

    public bool $showCreateModal = false;

    public string $createMode = 'manual';

    public string $title = '';

    public string $noteType = 'note';

    public string $content = '';

    public ?int $projectId = null;

    public mixed $file = null;

    public function openCreateModal(string $mode = 'manual'): void
    {
        $this->resetValidation();
        $this->createMode = in_array($mode, ['manual', 'upload'], true) ? $mode : 'manual';
        $this->showCreateModal = true;
    }

    public function saveCreation(WorkspaceService $workspaces, AssetService $assets): void
    {
        /** @var User $user */
        $user = Auth::user();
        Gate::forUser($user)->authorize('create', Asset::class);

        $workspace = $workspaces->activeFor($user);
        $project = null;

        if ($this->projectId !== null) {
            $project = Project::query()->find($this->projectId);

            if ($project === null || $project->workspace_id !== $workspace->id) {
                $this->addError('projectId', __('Selected project does not belong to your workspace.'));

                return;
            }
        }

        if ($this->createMode === 'manual') {
            $validated = $this->validate([
                'title' => ['required', 'string', 'max:180'],
                'noteType' => ['required', 'in:note,brief'],
                'content' => ['required', 'string', 'max:50000'],
            ]);

            $assets->createManualAsset(
                $workspace,
                new ManualAssetData(
                    title: (string) $validated['title'],
                    content: (string) $validated['content'],
                    type: AssetType::from((string) $validated['noteType']),
                    project: $project,
                ),
                $user,
            );
        } else {
            $validated = $this->validate([
                'title' => ['nullable', 'string', 'max:180'],
                'file' => ['required', 'file', 'max:10240'],
            ]);

            if (! $this->file instanceof UploadedFile) {
                $this->addError('file', __('Please select a file to upload.'));

                return;
            }

            try {
                $assets->uploadReference(
                    $workspace,
                    $this->file,
                    new AssetMeta(
                        title: $validated['title'] !== null ? (string) $validated['title'] : null,
                        project: $project,
                        referenceRole: 'reference',
                    ),
                    $user,
                );
            } catch (InvalidUploadException $e) {
                $this->addError('file', $e->getMessage());

                return;
            } catch (CrossWorkspaceException $e) {
                $this->addError('projectId', $e->getMessage());

                return;
            }
        }

        $this->reset(['title', 'content', 'file', 'projectId', 'showCreateModal']);
        $this->noteType = 'note';

        Flux::toast(variant: 'success', text: __('Creation added to My Creations.'));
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
        return $this->workspace()->projects()->orderBy('name')->get();
    }

    /**
     * @return Collection<int, Asset>
     */
    #[Computed]
    public function assets(): Collection
    {
        $query = $this->workspace()->assets()
            ->with(['currentVersion', 'projects', 'brandKits'])
            ->latest('updated_at');

        if (trim($this->search) !== '') {
            $term = trim($this->search);
            $query->where('title', 'like', "%{$term}%");
        }

        if ($this->typeFilter !== 'all') {
            $query->where('type', $this->typeFilter);
        }

        if ($this->projectFilter === 'unassigned') {
            $query->whereDoesntHave('projects');
        } elseif ($this->projectFilter !== 'all' && is_numeric($this->projectFilter)) {
            $projectId = (int) $this->projectFilter;
            $query->whereHas('projects', fn ($q) => $q->where('projects.id', $projectId));
        }

        return $query->get();
    }
}
