<?php

namespace App\Services;

use App\Enums\WorkspaceStatus;
use App\Enums\WorkspaceType;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Provisions and resolves each user's isolated personal workspace (BR01).
 */
class WorkspaceService
{
    public function __construct(
        private readonly AuditService $audit,
    ) {}

    public function ensurePersonalWorkspace(User $user, ?string $name = null): Workspace
    {
        return DB::transaction(function () use ($user, $name): Workspace {
            $existing = Workspace::query()
                ->where('owner_id', $user->id)
                ->where('type', WorkspaceType::Personal->value)
                ->first();

            if ($existing !== null) {
                return $existing;
            }

            $workspace = Workspace::query()->create([
                'owner_id' => $user->id,
                'type' => WorkspaceType::Personal,
                'name' => $name ?? "{$user->name}'s Workspace",
                'status' => WorkspaceStatus::Active,
            ]);

            $this->audit->record(
                action: 'workspace.created',
                workspace: $workspace,
                actor: $user,
                target: $workspace,
                metadata: ['type' => WorkspaceType::Personal->value],
            );

            return $workspace;
        });
    }

    /**
     * Resolve the active personal workspace for an authenticated active user.
     */
    public function activeFor(User $user): Workspace
    {
        if (! $user->isActive()) {
            throw new HttpException(403, 'Account is suspended.');
        }

        $workspace = $this->ensurePersonalWorkspace($user);

        if ($workspace->status !== WorkspaceStatus::Active) {
            throw new HttpException(403, 'Workspace is suspended.');
        }

        return $workspace;
    }
}
