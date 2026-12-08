<?php

namespace Tests\Feature\Core;

use App\Enums\UserRole;
use App\Exceptions\InvitationException;
use App\Livewire\Auth\AcceptInvitation;
use App\Livewire\Workspace\InvitationsIndex;
use App\Models\Invitation;
use App\Models\User;
use App\Services\InvitationService;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class OwnerBootstrapAndInvitationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_cli_bootstrap_provisions_verified_owner_without_default_credentials_and_blocks_second_owner(): void
    {
        $this->artisan('nk:create-owner')
            ->expectsQuestion('Owner full name', 'Nizar Khan')
            ->expectsQuestion('Owner email address', 'owner@nkstudio.test')
            ->expectsQuestion('Owner password (min 12 chars, letters & numbers)', 'SecureOwner2026!')
            ->expectsQuestion('Confirm owner password', 'SecureOwner2026!')
            ->assertExitCode(0);

        $owner = User::query()->where('email', 'owner@nkstudio.test')->firstOrFail();

        $this->assertSame(UserRole::Owner, $owner->role);
        $this->assertNotNull($owner->email_verified_at);
        $this->assertNotNull($owner->personalWorkspace);
        $this->assertDatabaseHas('audit_events', [
            'action' => 'owner.bootstrapped',
            'actor_user_id' => $owner->id,
        ]);

        // Second owner bootstrap must be refused.
        $this->artisan('nk:create-owner', [
            '--name' => 'Duplicate Owner',
            '--email' => 'owner2@nkstudio.test',
        ])->assertExitCode(1);

        $this->assertDatabaseMissing('users', ['email' => 'owner2@nkstudio.test']);
    }

    public function test_regular_member_cannot_access_invitations_console_or_issue_invites(): void
    {
        $member = User::factory()->withPersonalWorkspace()->create();

        $this->actingAs($member)
            ->get(route('invitations.index'))
            ->assertForbidden();

        $this->expectException(InvitationException::class);
        app(InvitationService::class)->issue($member, 'friend@example.com');
    }

    public function test_invitation_redemption_requires_email_verification_and_prevents_reuse(): void
    {
        Notification::fake();

        $owner = User::factory()->owner()->withPersonalWorkspace()->create();
        $issued = app(InvitationService::class)->issue($owner, 'invitee@nkstudio.test', UserRole::User, 48);

        // Plaintext token must never be stored in the database.
        $this->assertNotSame($issued->plainToken, $issued->invitation->token_hash);
        $this->assertSame(hash('sha256', $issued->plainToken), $issued->invitation->token_hash);

        Livewire::test(AcceptInvitation::class, ['token' => $issued->plainToken])
            ->assertSet('invalidReason', null)
            ->assertSet('invitedEmail', 'invitee@nkstudio.test')
            ->set('name', 'Aina Creator')
            ->set('password', 'CreatorPass123!')
            ->set('password_confirmation', 'CreatorPass123!')
            ->call('accept')
            ->assertRedirect(route('verification.notice'));

        $invitee = User::query()->where('email', 'invitee@nkstudio.test')->firstOrFail();

        $this->assertNull($invitee->email_verified_at);
        $this->assertNotNull($invitee->personalWorkspace);
        $this->assertNotNull($issued->invitation->refresh()->redeemed_at);
        Notification::assertSentTo($invitee, VerifyEmail::class);

        // Unverified invitee is blocked from workspace routes until email verification completes.
        $this->actingAs($invitee)
            ->get(route('dashboard'))
            ->assertRedirect(route('verification.notice'));

        // After verifying email, workspace dashboard opens normally.
        $invitee->markEmailAsVerified();
        $this->actingAs($invitee->refresh())
            ->get(route('dashboard'))
            ->assertOk();

        // Reusing the same token must be rejected.
        auth()->logout();
        Livewire::test(AcceptInvitation::class, ['token' => $issued->plainToken])
            ->assertSet('invalidReason', 'This invitation has already been redeemed.');
    }

    public function test_expired_and_revoked_invitations_are_rejected(): void
    {
        $owner = User::factory()->owner()->withPersonalWorkspace()->create();
        $service = app(InvitationService::class);

        $expired = $service->issue($owner, 'expired@nkstudio.test', UserRole::User, 1);
        $expired->invitation->update(['expires_at' => now()->subMinute()]);

        Livewire::test(AcceptInvitation::class, ['token' => $expired->plainToken])
            ->assertSet('invalidReason', 'This invitation has expired.');

        try {
            $service->redeem($expired->plainToken, 'Late User', 'LatePassword123!');
            $this->fail('Expected expired invitation to fail.');
        } catch (InvitationException) {
            $this->addToAssertionCount(1);
        }

        $revoked = $service->issue($owner, 'revoked@nkstudio.test', UserRole::User, 24);
        $this->actingAs($owner);

        Livewire::test(InvitationsIndex::class)
            ->call('revokeInvitation', $revoked->invitation->id);

        $this->assertNotNull(Invitation::query()->findOrFail($revoked->invitation->id)->revoked_at);

        auth()->logout();
        Livewire::test(AcceptInvitation::class, ['token' => $revoked->plainToken])
            ->assertSet('invalidReason', 'This invitation has been revoked.');
    }
}
