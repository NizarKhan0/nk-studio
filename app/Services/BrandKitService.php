<?php

namespace App\Services;

use App\Models\BrandKit;
use App\Models\Project;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Facades\DB;

/**
 * Manages workspace-scoped Brand Kits while preserving linked projects and shared assets on delete.
 */
class BrandKitService
{
    public function __construct(
        private readonly AuditService $audit,
    ) {}

    /**
     * @param  array<string, mixed>  $identity
     * @param  array<string, mixed>  $voice
     * @param  list<string>  $facts
     */
    public function create(
        Workspace $workspace,
        string $name,
        array $identity,
        array $voice,
        array $facts,
        User $actor,
    ): BrandKit {
        return DB::transaction(function () use ($workspace, $name, $identity, $voice, $facts, $actor): BrandKit {
            $brandKit = BrandKit::query()->create([
                'workspace_id' => $workspace->id,
                'name' => trim($name),
                'identity' => $identity,
                'voice' => $voice,
                'facts' => array_values(array_filter(array_map('trim', $facts), fn (string $fact): bool => $fact !== '')),
            ]);

            $this->audit->record(
                action: 'brand_kit.created',
                workspace: $workspace,
                actor: $actor,
                target: $brandKit,
            );

            return $brandKit;
        });
    }

    /**
     * @param  array<string, mixed>  $identity
     * @param  array<string, mixed>  $voice
     * @param  list<string>  $facts
     */
    public function update(
        BrandKit $brandKit,
        string $name,
        array $identity,
        array $voice,
        array $facts,
        User $actor,
    ): BrandKit {
        $workspace = $brandKit->workspace;

        return DB::transaction(function () use ($brandKit, $workspace, $name, $identity, $voice, $facts, $actor): BrandKit {
            $brandKit->update([
                'name' => trim($name),
                'identity' => $identity,
                'voice' => $voice,
                'facts' => array_values(array_filter(array_map('trim', $facts), fn (string $fact): bool => $fact !== '')),
            ]);

            $this->audit->record(
                action: 'brand_kit.updated',
                workspace: $workspace,
                actor: $actor,
                target: $brandKit,
            );

            return $brandKit->refresh();
        });
    }

    /**
     * Detaches the brand kit from any workspace projects before deletion so composite FK RESTRICT is honored
     * without deleting projects or shared assets (BR03/BR12).
     */
    public function delete(BrandKit $brandKit, User $actor): void
    {
        $workspace = $brandKit->workspace;
        $brandKitId = $brandKit->id;
        $brandKitName = $brandKit->name;

        DB::transaction(function () use ($brandKit, $workspace, $brandKitId, $brandKitName, $actor): void {
            Project::query()
                ->where('workspace_id', $workspace->id)
                ->where('brand_kit_id', $brandKit->id)
                ->update(['brand_kit_id' => null]);

            $brandKit->delete();

            $this->audit->record(
                action: 'brand_kit.deleted',
                workspace: $workspace,
                actor: $actor,
                metadata: ['brand_kit_id' => $brandKitId, 'name' => $brandKitName],
            );
        });
    }
}
