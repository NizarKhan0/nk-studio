<?php

namespace App\Services;

use App\Data\IssuedInvitation;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Exceptions\InvitationException;
use App\Models\Invitation;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Issues, revokes and redeems single-use hashed expiring invitations requiring email verification (T03).
 */
class InvitationService
{
    public function __construct(
        private readonly WorkspaceService $workspaces,
        private readonly AuditService $audit,
    ) {}

    public function issue(
        User $issuer,
        string $email,
        UserRole $role = UserRole::User,
        int $expiresInHours = 72,
    ): IssuedInvitation {
        if (! $issuer->canManageInvitations()) {
            throw new InvitationException('You are not authorized to issue invitations.');
        }

        if ($role === UserRole::Owner) {
            throw new InvitationException('Owner accounts can only be provisioned via CLI bootstrap.');
        }

        $normalizedEmail = Str::lower(trim($email));

        if (User::query()->where('email', $normalizedEmail)->exists()) {
            throw new InvitationException('A user with this email address already exists.');
        }

        $plainToken = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $plainToken);

        $invitation = DB::transaction(function () use ($issuer, $normalizedEmail, $tokenHash, $role, $expiresInHours): Invitation {
            $invitation = Invitation::query()->create([
                'email' => $normalizedEmail,
                'token_hash' => $tokenHash,
                'role' => $role,
                'invited_by' => $issuer->id,
                'expires_at' => now()->addHours(max(1, min($expiresInHours, 720))),
            ]);

            $this->audit->record(
                action: 'invitation.issued',
                actor: $issuer,
                target: $invitation,
                metadata: [
                    'email' => $normalizedEmail,
                    'role' => $role->value,
                    'expires_at' => $invitation->expires_at->toIso8601String(),
                ],
            );

            return $invitation;
        });

        return new IssuedInvitation($invitation, $plainToken);
    }

    public function findByPlainToken(string $plainToken): ?Invitation
    {
        if (strlen($plainToken) < 16) {
            return null;
        }

        return Invitation::query()
            ->where('token_hash', hash('sha256', $plainToken))
            ->first();
    }

    public function revoke(Invitation $invitation, User $actor): Invitation
    {
        if (! $actor->canManageInvitations()) {
            throw new InvitationException('You are not authorized to revoke invitations.');
        }

        if ($invitation->isRedeemed()) {
            throw new InvitationException('Cannot revoke an invitation that has already been redeemed.');
        }

        if ($invitation->isRevoked()) {
            return $invitation;
        }

        return DB::transaction(function () use ($invitation, $actor): Invitation {
            $invitation->update(['revoked_at' => now()]);

            $this->audit->record(
                action: 'invitation.revoked',
                actor: $actor,
                target: $invitation,
                metadata: ['email' => $invitation->email],
            );

            return $invitation->refresh();
        });
    }

    /**
     * Atomically redeems an invitation token, creates an unverified user (email verification required),
     * provisions their personal workspace, and dispatches Laravel's Registered verification event.
     */
    public function redeem(string $plainToken, string $name, string $password): User
    {
        $tokenHash = hash('sha256', $plainToken);

        $user = DB::transaction(function () use ($tokenHash, $name, $password): User {
            $invitation = Invitation::query()
                ->where('token_hash', $tokenHash)
                ->lockForUpdate()
                ->first();

            if ($invitation === null) {
                throw new InvitationException('This invitation link is invalid.');
            }

            if ($invitation->isRevoked()) {
                throw new InvitationException('This invitation has been revoked.');
            }

            if ($invitation->isRedeemed()) {
                throw new InvitationException('This invitation has already been used.');
            }

            if ($invitation->isExpired()) {
                throw new InvitationException('This invitation has expired.');
            }

            if (User::query()->where('email', $invitation->email)->exists()) {
                throw new InvitationException('An account with this email address already exists.');
            }

            // Invited accounts explicitly require email verification (`email_verified_at = null`, T03).
            $user = User::query()->create([
                'name' => trim($name),
                'email' => $invitation->email,
                'password' => $password,
                'role' => $invitation->role,
                'status' => UserStatus::Active,
            ]);

            $workspace = $this->workspaces->ensurePersonalWorkspace($user);

            $invitation->update([
                'redeemed_at' => now(),
                'redeemed_by_user_id' => $user->id,
            ]);

            $this->audit->record(
                action: 'invitation.redeemed',
                workspace: $workspace,
                actor: $user,
                target: $invitation,
                metadata: ['email' => $user->email, 'role' => $user->role->value],
            );

            return $user;
        });

        event(new Registered($user));

        return $user;
    }
}
