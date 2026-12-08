<?php

namespace App\Policies;

use App\Models\BrandKit;
use App\Models\User;

/**
 * Default-deny workspace ownership policy for Brand Kits (BR01).
 */
class BrandKitPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isActive();
    }

    public function create(User $user): bool
    {
        return $user->isActive();
    }

    public function view(User $user, BrandKit $brandKit): bool
    {
        return $user->isActive() && $brandKit->workspace->isOwnedBy($user);
    }

    public function update(User $user, BrandKit $brandKit): bool
    {
        return $this->view($user, $brandKit);
    }

    public function delete(User $user, BrandKit $brandKit): bool
    {
        return $this->view($user, $brandKit);
    }
}
