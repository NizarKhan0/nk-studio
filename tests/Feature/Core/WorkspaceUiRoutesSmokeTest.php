<?php

namespace Tests\Feature\Core;

use App\Data\ManualAssetData;
use App\Enums\AssetType;
use App\Models\User;
use App\Services\AssetService;
use App\Services\BrandKitService;
use App\Services\ProjectService;
use App\Services\WorkspaceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WorkspaceUiRoutesSmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_wp01_workspace_screens_render_cleanly_with_expected_controls(): void
    {
        Storage::fake('local');

        $owner = User::factory()->owner()->withPersonalWorkspace('Smoke Workspace')->create();
        $workspace = app(WorkspaceService::class)->activeFor($owner);
        $kit = app(BrandKitService::class)->create($workspace, 'Smoke Brand', ['tagline' => 'Clean'], ['tone' => 'Clear'], ['Fact A'], $owner);
        $project = app(ProjectService::class)->create($workspace, 'Smoke Project', 'Objective', $kit, $owner);
        $asset = app(AssetService::class)->createManualAsset($workspace, new ManualAssetData('Smoke Brief', 'Brief body', AssetType::Brief, $project), $owner);

        // Guest landing & login pages render without public Sign up links.
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Think. Create. Produce.')
            ->assertDontSee('Sign up');

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Invite-only workspace')
            ->assertDontSee('Sign up');

        // Authenticated workspace screens render cleanly.
        $this->actingAs($owner)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Quick Create')
            ->assertSee('Smoke Brief')
            ->assertSee('NK Copilot')
            ->assertSee('WP-03');

        $this->actingAs($owner)
            ->get(route('creations.index'))
            ->assertOk()
            ->assertSee('My Creations')
            ->assertSee('Smoke Brief');

        $this->actingAs($owner)
            ->get(route('creations.show', $asset))
            ->assertOk()
            ->assertSee('Version History')
            ->assertSee('Smoke Brief')
            ->assertSee('Smoke Project');

        $this->actingAs($owner)
            ->get(route('projects.index'))
            ->assertOk()
            ->assertSee('Smoke Project')
            ->assertSee('Smoke Brand');

        $this->actingAs($owner)
            ->get(route('brand-kits.index'))
            ->assertOk()
            ->assertSee('Smoke Brand')
            ->assertSee('Fact A');

        $this->actingAs($owner)
            ->get(route('invitations.index'))
            ->assertOk()
            ->assertSee('Issue New Invitation');

        $this->actingAs($owner)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Self-service account deletion is disabled')
            ->assertDontSee('Delete account');
    }
}
