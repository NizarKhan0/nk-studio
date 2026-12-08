<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\User;

/**
 * Default-deny workspace ownership policy for projects (BR01).
 */
class ProjectPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isActive();
    }

    public function create(User $user): bool
    {
        return $user->isActive();
    }

    public function view(User $user, Project $project): bool
    {
        return $user->isActive() && $project->workspace->isOwnedBy($user);
    }

    public function update(User $user, Project $project): bool
    {
        return $this->view($user, $project);
    }

    public function delete(User $user, Project $project): bool
    {
        return $this->view($user, $project);
    }
}
