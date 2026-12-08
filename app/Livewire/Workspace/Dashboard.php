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
use App\Services\FeatureFlagService;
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

#[Title('Workspace')]
class Dashboard extends Component
{
    use WithFileUploads;

    public string $quickTab = 'manual';

    public string $noteTitle = '';

    public string $noteType = 'note';

    public string $noteContent = '';

    public ?int $selectedProjectId = null;

    public string $uploadTitle = '';

    public mixed $referenceFile = null;

    public function saveManualCreation(WorkspaceService $workspaces, AssetService $assets): void
    {
        /** @var User $user */
        $user = Auth::user();
        Gate::forUser($user)->authorize('create', Asset::class);

        $validated = $this->validate([
            'noteTitle' => ['required', 'string', 'max:180'],
            'noteType' => ['required', 'in:note,brief'],
            'noteContent' => ['required', 'string', 'max:50000'],
            'selectedProjectId' => ['nullable', 'integer'],
        ]);

        $workspace = $workspaces->activeFor($user);
        $project = $this->resolveOptionalProject($workspace, $validated['selectedProjectId']);

        try {
            $assets->createManualAsset(
                $workspace,
                new ManualAssetData(
                    title: (string) $validated['noteTitle'],
                    content: (string) $validated['noteContent'],
                    type: AssetType::from((string) $validated['noteType']),
                    project: $project,
                ),
                $user,
            );
        } catch (CrossWorkspaceException $e) {
            $this->addError('selectedProjectId', $e->getMessage());

            return;
        }

        $this->reset(['noteTitle', 'noteContent', 'selectedProjectId']);
        $this->noteType = 'note';

        Flux::toast(variant: 'success', text: __('Saved to My Creations.'));
    }

    public function saveReferenceUpload(WorkspaceService $workspaces, AssetService $assets): void
    {
        /** @var User $user */
        $user = Auth::user();
        Gate::forUser($user)->authorize('create', Asset::class);

        $validated = $this->validate([
            'uploadTitle' => ['nullable', 'string', 'max:180'],
            'referenceFile' => ['required', 'file', 'max:10240'],
            'selectedProjectId' => ['nullable', 'integer'],
        ]);

        if (! $this->referenceFile instanceof UploadedFile) {
            $this->addError('referenceFile', __('Please choose a valid file to upload.'));

            return;
        }

        $workspace = $workspaces->activeFor($user);
        $project = $this->resolveOptionalProject($workspace, $validated['selectedProjectId']);

        try {
            $assets->uploadReference(
                $workspace,
                $this->referenceFile,
                new AssetMeta(
                    title: $validated['uploadTitle'] !== null ? (string) $validated['uploadTitle'] : null,
                    project: $project,
                    referenceRole: 'reference',
                ),
                $user,
            );
        } catch (InvalidUploadException $e) {
            $this->addError('referenceFile', $e->getMessage());

            return;
        } catch (CrossWorkspaceException $e) {
            $this->addError('selectedProjectId', $e->getMessage());

            return;
        }

        $this->reset(['uploadTitle', 'referenceFile', 'selectedProjectId']);

        Flux::toast(variant: 'success', text: __('Reference uploaded to My Creations.'));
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
            ->orderByDesc('updated_at')
            ->get();
    }

    /**
     * @return Collection<int, Asset>
     */
    #[Computed]
    public function recentAssets(): Collection
    {
        return $this->workspace()->assets()
            ->with(['currentVersion', 'projects'])
            ->latest('updated_at')
            ->limit(6)
            ->get();
    }

    /**
     * @return array{assets: int, projects: int, brandKits: int, enabledStudios: int}
     */
    #[Computed]
    public function stats(): array
    {
        $studios = $this->studios();
        $enabledCount = count(array_filter($studios, fn (array $studio): bool => $studio['enabled']));
        $workspace = $this->workspace();

        return [
            'assets' => $workspace->assets()->count(),
            'projects' => $workspace->projects()->count(),
            'brandKits' => $workspace->brandKits()->count(),
            'enabledStudios' => $enabledCount,
        ];
    }

    /**
     * @return array<string, array{enabled: bool, name: string, summary: string, target_wp: string}>
     */
    #[Computed]
    public function studios(): array
    {
        return app(FeatureFlagService::class)->allStudios();
    }

    private function resolveOptionalProject(Workspace $workspace, mixed $projectId): ?Project
    {
        if ($projectId === null || $projectId === '') {
            return null;
        }

        $project = Project::query()->find((int) $projectId);

        if ($project === null || $project->workspace_id !== $workspace->id) {
            throw new CrossWorkspaceException('Selected project does not belong to your workspace.');
        }

        return $project;
    }
}
