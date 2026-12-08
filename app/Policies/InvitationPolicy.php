<?php

namespace App\Policies;

use App\Models\Invitation;
use App\Models\User;

/**
 * Restricts invitation issuance and revocation strictly to active owner/admin users (T03).
 */
class InvitationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canManageInvitations();
    }

    public function create(User $user): bool
    {
        return $user->canManageInvitations();
    }

    public function revoke(User $user, Invitation $invitation): bool
    {
        return $user->canManageInvitations();
    }
}
