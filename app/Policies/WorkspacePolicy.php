<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Workspace;

/**
 * Default-deny personal workspace ownership policy (BR01 / SECURITY).
 * Admins never inherit implicit access to another user's private workspace.
 */
class WorkspacePolicy
{
    public function view(User $user, Workspace $workspace): bool
    {
        return $user->isActive() && $workspace->isOwnedBy($user);
    }

    public function update(User $user, Workspace $workspace): bool
    {
        return $user->isActive() && $workspace->isOwnedBy($user);
    }
}
