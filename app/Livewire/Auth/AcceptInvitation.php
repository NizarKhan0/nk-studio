<?php

namespace App\Livewire\Auth;

use App\Concerns\PasswordValidationRules;
use App\Exceptions\InvitationException;
use App\Services\InvitationService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.auth')]
#[Title('Accept Invitation')]
class AcceptInvitation extends Component
{
    use PasswordValidationRules;

    public string $token = '';

    public string $invitedEmail = '';

    public string $invitedRoleLabel = '';

    public ?string $invalidReason = null;

    public string $name = '';

    public string $password = '';

    public string $password_confirmation = '';

    public function mount(string $token, InvitationService $invitations): void
    {
        $this->token = $token;
        $invitation = $invitations->findByPlainToken($token);

        if ($invitation === null) {
            $this->invalidReason = __('This invitation link is invalid.');

            return;
        }

        if ($invitation->isRevoked()) {
            $this->invalidReason = __('This invitation has been revoked.');

            return;
        }

        if ($invitation->isRedeemed()) {
            $this->invalidReason = __('This invitation has already been redeemed.');

            return;
        }

        if ($invitation->isExpired()) {
            $this->invalidReason = __('This invitation has expired.');

            return;
        }

        $this->invitedEmail = $invitation->email;
        $this->invitedRoleLabel = $invitation->role->label();
    }

    public function accept(InvitationService $invitations): void
    {
        if ($this->invalidReason !== null) {
            return;
        }

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:120'],
            'password' => $this->passwordRules(),
        ]);

        try {
            $user = $invitations->redeem(
                plainToken: $this->token,
                name: (string) $validated['name'],
                password: (string) $validated['password'],
            );
        } catch (InvitationException $e) {
            $this->invalidReason = $e->getMessage();

            return;
        }

        Auth::login($user);
        Session::regenerate();

        $this->redirect(route('verification.notice'), navigate: false);
    }
}
