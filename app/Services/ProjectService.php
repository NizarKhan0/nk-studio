<?php

namespace App\Services;

use App\Enums\ProjectStatus;
use App\Exceptions\CrossWorkspaceException;
use App\Models\BrandKit;
use App\Models\Project;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Facades\DB;

/**
 * Manages workspace-scoped projects with server-side Brand Kit ownership enforcement (BR01/BR02/BR12).
 */
class ProjectService
{
    public function __construct(
        private readonly AuditService $audit,
    ) {}

    public function create(
        Workspace $workspace,
        string $name,
        ?string $objective,
        ?BrandKit $brandKit,
        User $actor,
    ): Project {
        $this->assertBrandKitInWorkspace($workspace, $brandKit);

        return DB::transaction(function () use ($workspace, $name, $objective, $brandKit, $actor): Project {
            $project = Project::query()->create([
                'workspace_id' => $workspace->id,
                'brand_kit_id' => $brandKit?->id,
                'name' => trim($name),
                'objective' => $objective !== null && trim($objective) !== '' ? trim($objective) : null,
                'status' => ProjectStatus::Active,
            ]);

            $this->audit->record(
                action: 'project.created',
                workspace: $workspace,
                actor: $actor,
                target: $project,
                metadata: ['brand_kit_id' => $brandKit?->id],
            );

            return $project;
        });
    }

    public function update(
        Project $project,
        string $name,
        ?string $objective,
        ?BrandKit $brandKit,
        ProjectStatus $status,
        User $actor,
    ): Project {
        $workspace = $project->workspace;
        $this->assertBrandKitInWorkspace($workspace, $brandKit);

        return DB::transaction(function () use ($project, $workspace, $name, $objective, $brandKit, $status, $actor): Project {
            $project->update([
                'name' => trim($name),
                'objective' => $objective !== null && trim($objective) !== '' ? trim($objective) : null,
                'brand_kit_id' => $brandKit?->id,
                'status' => $status,
            ]);

            $this->audit->record(
                action: 'project.updated',
                workspace: $workspace,
                actor: $actor,
                target: $project,
                metadata: ['brand_kit_id' => $brandKit?->id, 'status' => $status->value],
            );

            return $project->refresh();
        });
    }

    /**
     * Deleting a project removes only `project_assets` links (DB cascade); shared assets survive (BR12).
     */
    public function delete(Project $project, User $actor): void
    {
        $workspace = $project->workspace;
        $projectId = $project->id;
        $projectName = $project->name;

        DB::transaction(function () use ($project, $workspace, $projectId, $projectName, $actor): void {
            $project->delete();

            $this->audit->record(
                action: 'project.deleted',
                workspace: $workspace,
                actor: $actor,
                metadata: ['project_id' => $projectId, 'name' => $projectName],
            );
        });
    }

    private function assertBrandKitInWorkspace(Workspace $workspace, ?BrandKit $brandKit): void
    {
        if ($brandKit !== null && $brandKit->workspace_id !== $workspace->id) {
            throw new CrossWorkspaceException('Brand kit does not belong to this workspace.');
        }
    }
}
