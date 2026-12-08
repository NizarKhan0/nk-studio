<?php

namespace App\Policies;

use App\Models\Asset;
use App\Models\User;

/**
 * Default-deny workspace ownership policy for assets, versions and private file downloads (BR01).
 */
class AssetPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isActive();
    }

    public function create(User $user): bool
    {
        return $user->isActive();
    }

    public function view(User $user, Asset $asset): bool
    {
        return $user->isActive() && $asset->workspace->isOwnedBy($user);
    }

    public function update(User $user, Asset $asset): bool
    {
        return $this->view($user, $asset);
    }

    public function delete(User $user, Asset $asset): bool
    {
        return $this->view($user, $asset);
    }

    public function download(User $user, Asset $asset): bool
    {
        return $this->view($user, $asset);
    }
}
