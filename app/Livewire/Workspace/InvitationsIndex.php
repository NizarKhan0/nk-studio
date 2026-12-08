<?php

namespace App\Livewire\Workspace;

use App\Enums\UserRole;
use App\Exceptions\InvitationException;
use App\Models\Invitation;
use App\Models\User;
use App\Services\InvitationService;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Invitations')]
class InvitationsIndex extends Component
{
    public string $email = '';

    public string $role = 'user';

    public int $expiresInHours = 72;

    public ?string $lastIssuedUrl = null;

    public ?string $lastIssuedEmail = null;

    public function mount(): void
    {
        /** @var User $user */
        $user = Auth::user();
        Gate::forUser($user)->authorize('viewAny', Invitation::class);
    }

    public function issueInvitation(InvitationService $invitations): void
    {
        /** @var User $user */
        $user = Auth::user();
        Gate::forUser($user)->authorize('create', Invitation::class);

        $validated = $this->validate([
            'email' => ['required', 'email', 'max:255'],
            'role' => ['required', 'in:user,admin'],
            'expiresInHours' => ['required', 'integer', 'min:1', 'max:720'],
        ]);

        try {
            $issued = $invitations->issue(
                issuer: $user,
                email: (string) $validated['email'],
                role: UserRole::from((string) $validated['role']),
                expiresInHours: (int) $validated['expiresInHours'],
            );
        } catch (InvitationException $e) {
            $this->addError('email', $e->getMessage());

            return;
        }

        $this->lastIssuedUrl = route('invitations.accept', ['token' => $issued->plainToken]);
        $this->lastIssuedEmail = $issued->invitation->email;
        $this->reset('email');
        $this->role = 'user';
        $this->expiresInHours = 72;

        Flux::toast(variant: 'success', text: __('Invitation created. Copy the one-time link now.'));
    }

    public function revokeInvitation(int $invitationId, InvitationService $invitations): void
    {
        /** @var User $user */
        $user = Auth::user();
        $invitation = Invitation::query()->findOrFail($invitationId);
        Gate::forUser($user)->authorize('revoke', $invitation);

        try {
            $invitations->revoke($invitation, $user);
        } catch (InvitationException $e) {
            Flux::toast(variant: 'danger', text: $e->getMessage());

            return;
        }

        Flux::toast(variant: 'success', text: __('Invitation revoked.'));
    }

    /**
     * @return Collection<int, Invitation>
     */
    #[Computed]
    public function invitations(): Collection
    {
        return Invitation::query()
            ->with(['inviter', 'redeemedBy'])
            ->latest('created_at')
            ->get();
    }
}
