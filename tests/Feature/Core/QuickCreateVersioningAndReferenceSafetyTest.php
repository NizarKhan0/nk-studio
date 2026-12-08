<?php

namespace Tests\Feature\Core;

use App\Exceptions\AssetInUseException;
use App\Livewire\Workspace\AssetDetail;
use App\Livewire\Workspace\Dashboard;
use App\Models\Asset;
use App\Models\AssetVersion;
use App\Models\User;
use App\Services\AssetService;
use App\Services\BrandKitService;
use App\Services\ProjectService;
use App\Services\WorkspaceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class QuickCreateVersioningAndReferenceSafetyTest extends TestCase
{
    use RefreshDatabase;

    public function test_quick_create_manual_brief_and_reference_upload_work_without_project_and_stream_safely(): void
    {
        Storage::fake('local');

        $user = User::factory()->withPersonalWorkspace()->create();
        $this->actingAs($user);

        // 1. Quick Create manual brief without selecting a project (BR02).
        Livewire::test(Dashboard::class)
            ->set('noteTitle', 'Hari Raya Hero Campaign')
            ->set('noteType', 'brief')
            ->set('noteContent', 'Target: Malaysian SMEs. Message: Fresh creative studio.')
            ->call('saveManualCreation')
            ->assertHasNoErrors();

        $brief = Asset::query()->where('title', 'Hari Raya Hero Campaign')->firstOrFail();
        $this->assertNotNull($brief->currentVersion);
        $this->assertSame(1, $brief->currentVersion->version_no);
        Storage::disk('local')->assertExists($brief->currentVersion->storage_key);

        // 2. Quick Create reference PNG upload.
        $png = UploadedFile::fake()->image('hero-poster.png', 120, 80);

        Livewire::test(Dashboard::class)
            ->set('quickTab', 'upload')
            ->set('uploadTitle', 'Hero Poster Reference')
            ->set('referenceFile', $png)
            ->call('saveReferenceUpload')
            ->assertHasNoErrors();

        $poster = Asset::query()->where('title', 'Hero Poster Reference')->firstOrFail();
        $posterVersion = $poster->currentVersion;
        $this->assertNotNull($posterVersion);
        Storage::disk('local')->assertExists($posterVersion->storage_key);

        // Download enforces nosniff, CSP sandbox and attachment disposition.
        $download = $this->get(route('assets.download', ['asset' => $poster, 'version' => $posterVersion]));
        $download->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Content-Security-Policy', "default-src 'none'; sandbox");
        $this->assertStringContainsString('attachment;', (string) $download->headers->get('Content-Disposition'));

        // Preview serves verified raster images inline with nosniff.
        $preview = $this->get(route('assets.preview', ['asset' => $poster, 'version' => $posterVersion]));
        $preview->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('inline;', (string) $preview->headers->get('Content-Disposition'));

        // Mismatched asset/version pair must return 404.
        $this->get(route('assets.download', ['asset' => $brief, 'version' => $posterVersion]))
            ->assertNotFound();

        // Spoofed upload via Quick Create is rejected cleanly with a validation error.
        $spoofed = UploadedFile::fake()->createWithContent('shell.png', '<?php echo "owned"; ?>');

        Livewire::test(Dashboard::class)
            ->set('quickTab', 'upload')
            ->set('referenceFile', $spoofed)
            ->call('saveReferenceUpload')
            ->assertHasErrors(['referenceFile']);
    }

    public function test_immutable_version_restore_preserves_originals_and_shared_assets_survive_unlink_and_project_delete(): void
    {
        Storage::fake('local');

        $user = User::factory()->withPersonalWorkspace()->create();
        $workspace = app(WorkspaceService::class)->activeFor($user);
        $assetService = app(AssetService::class);
        $projectService = app(ProjectService::class);
        $brandKitService = app(BrandKitService::class);

        $brandKit = $brandKitService->create($workspace, 'NK Brand', ['tagline' => 'Think. Create.'], ['tone' => 'Crisp'], ['Fact 1'], $user);
        $project = $projectService->create($workspace, 'Launch Q1', 'Launch deliverables', $brandKit, $user);

        $this->actingAs($user);

        Livewire::test(Dashboard::class)
            ->set('noteTitle', 'Landing Copy')
            ->set('noteType', 'note')
            ->set('noteContent', 'Version one original text')
            ->set('selectedProjectId', $project->id)
            ->call('saveManualCreation')
            ->assertHasNoErrors();

        $asset = Asset::query()->where('title', 'Landing Copy')->firstOrFail();
        /** @var AssetVersion $v1 */
        $v1 = $asset->currentVersion;
        $v1Checksum = $v1->checksum_sha256;

        // Create immutable v2 revision.
        Livewire::test(AssetDetail::class, ['asset' => $asset])
            ->set('revisionContent', 'Version two refined text')
            ->call('saveTextVersion')
            ->assertHasNoErrors();

        $asset->refresh();
        $this->assertSame(2, $asset->versions()->count());
        /** @var AssetVersion $v2 */
        $v2 = $asset->currentVersion;
        $this->assertSame(2, $v2->version_no);
        $this->assertSame($v1->id, $v2->parent_version_id);

        // Restore v1 — both v1 and v2 stay immutable and untouched (BR03).
        Livewire::test(AssetDetail::class, ['asset' => $asset])
            ->call('restoreVersion', $v1->id);

        $asset->refresh();
        $this->assertSame($v1->id, $asset->current_version_id);
        $this->assertSame(2, $asset->versions()->count());
        $this->assertSame($v1Checksum, $v1->refresh()->checksum_sha256);
        $this->assertSame('Version one original text', $assetService->readTextContent($v1));
        $this->assertSame('Version two refined text', $assetService->readTextContent($v2));

        // Reference-safe deletion refuses to delete asset while linked to project (BR12).
        try {
            $assetService->deleteAsset($asset, $user);
            $this->fail('Expected linked asset deletion to be blocked.');
        } catch (AssetInUseException) {
            $this->addToAssertionCount(1);
        }

        // Deleting Brand Kit detaches from project cleanly without deleting project or asset.
        $brandKitService->delete($brandKit, $user);
        $this->assertNull($project->refresh()->brand_kit_id);
        $this->assertDatabaseHas('assets', ['id' => $asset->id]);

        // Deleting project removes link only; shared asset survives intact (BR12).
        $projectService->delete($project, $user);
        $this->assertDatabaseMissing('projects', ['id' => $project->id]);
        $this->assertDatabaseHas('assets', ['id' => $asset->id]);
        $this->assertSame(0, $asset->projects()->count());

        // Now that the asset is unreferenced, deletion succeeds and removes private blobs.
        $v1Key = $v1->storage_key;
        $v2Key = $v2->storage_key;

        $assetService->deleteAsset($asset, $user);

        $this->assertDatabaseMissing('assets', ['id' => $asset->id]);
        Storage::disk('local')->assertMissing($v1Key);
        Storage::disk('local')->assertMissing($v2Key);
        $this->assertDatabaseHas('audit_events', [
            'workspace_id' => $workspace->id,
            'action' => 'asset.deleted',
        ]);
    }
}
