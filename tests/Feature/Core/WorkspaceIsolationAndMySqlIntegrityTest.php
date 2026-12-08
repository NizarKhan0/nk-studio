<?php

namespace Tests\Feature\Core;

use App\Data\ManualAssetData;
use App\Enums\AssetType;
use App\Livewire\Workspace\AssetDetail;
use App\Livewire\Workspace\BrandKitsIndex;
use App\Livewire\Workspace\ProjectsIndex;
use App\Models\User;
use App\Services\AssetService;
use App\Services\BrandKitService;
use App\Services\ProjectService;
use App\Services\WorkspaceService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class WorkspaceIsolationAndMySqlIntegrityTest extends TestCase
{
    use RefreshDatabase;

    public function test_runs_on_isolated_mysql_testing_database(): void
    {
        $this->assertSame('mysql', config('database.default'));
        $this->assertSame('nk_studio_testing', config('database.connections.mysql.database'));
    }

    public function test_two_users_and_admin_cannot_access_another_users_private_workspace_resources(): void
    {
        Storage::fake('local');

        $userA = User::factory()->withPersonalWorkspace('User A Studio')->create();
        $userB = User::factory()->withPersonalWorkspace('User B Studio')->create();
        $admin = User::factory()->admin()->withPersonalWorkspace('Admin Studio')->create();

        $wsA = app(WorkspaceService::class)->activeFor($userA);
        $kitA = app(BrandKitService::class)->create($wsA, 'Secret Brand', ['tagline' => 'Private'], ['tone' => 'Direct'], ['Verified fact'], $userA);
        $projectA = app(ProjectService::class)->create($wsA, 'Secret Project', 'Confidential objective', $kitA, $userA);
        $assetA = app(AssetService::class)->createManualAsset($wsA, new ManualAssetData('Secret Brief', 'Top secret brief content', AssetType::Brief, $projectA), $userA);

        foreach ([$userB, $admin] as $intruder) {
            // Asset detail, download and preview must all return 403 for both another member AND an admin.
            $this->actingAs($intruder)
                ->get(route('creations.show', $assetA))
                ->assertForbidden();

            $this->actingAs($intruder)
                ->get(route('assets.download', ['asset' => $assetA, 'version' => $assetA->currentVersion]))
                ->assertForbidden();

            $this->actingAs($intruder)
                ->get(route('assets.preview', ['asset' => $assetA, 'version' => $assetA->currentVersion]))
                ->assertForbidden();

            // Livewire component mount and edit/delete actions on foreign resources must be denied.
            $this->actingAs($intruder);

            Livewire::test(AssetDetail::class, ['asset' => $assetA])
                ->assertForbidden();

            Livewire::test(ProjectsIndex::class)
                ->call('deleteProject', $projectA->id)
                ->assertForbidden();

            Livewire::test(BrandKitsIndex::class)
                ->call('deleteBrandKit', $kitA->id)
                ->assertForbidden();

            // Intruder cannot link User A's Brand Kit into their own new project.
            Livewire::test(ProjectsIndex::class)
                ->set('name', 'Cross-Workspace Attempt')
                ->set('brandKitId', $kitA->id)
                ->call('saveProject')
                ->assertHasErrors(['brandKitId']);
        }

        // Verify User A's records remain completely untouched.
        $this->assertDatabaseHas('projects', ['id' => $projectA->id, 'workspace_id' => $wsA->id]);
        $this->assertDatabaseHas('brand_kits', ['id' => $kitA->id, 'workspace_id' => $wsA->id]);
        $this->assertDatabaseHas('assets', ['id' => $assetA->id, 'workspace_id' => $wsA->id]);
    }

    public function test_mysql_enforces_composite_workspace_foreign_keys_and_same_asset_version_integrity(): void
    {
        Storage::fake('local');

        $userA = User::factory()->withPersonalWorkspace()->create();
        $userB = User::factory()->withPersonalWorkspace()->create();

        $wsA = app(WorkspaceService::class)->activeFor($userA);
        $wsB = app(WorkspaceService::class)->activeFor($userB);

        $kitA = app(BrandKitService::class)->create($wsA, 'Brand A', [], [], [], $userA);
        $projectA = app(ProjectService::class)->create($wsA, 'Project A', null, $kitA, $userA);
        $assetA = app(AssetService::class)->createManualAsset($wsA, new ManualAssetData('Asset A', 'Body A', AssetType::Note), $userA);
        $assetB = app(AssetService::class)->createManualAsset($wsB, new ManualAssetData('Asset B', 'Body B', AssetType::Note), $userB);

        // 1. Cross-workspace project -> brand_kit link must be rejected by MySQL composite FK.
        $this->assertMySqlForeignKeyRejection(function () use ($wsB, $kitA): void {
            DB::table('projects')->insert([
                'workspace_id' => $wsB->id,
                'brand_kit_id' => $kitA->id,
                'name' => 'Cross-Tenant Project',
                'status' => 'active',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        // 2. Cross-workspace project_assets link must be rejected by MySQL composite FK.
        $this->assertMySqlForeignKeyRejection(function () use ($wsA, $projectA, $assetB): void {
            DB::table('project_assets')->insert([
                'workspace_id' => $wsA->id,
                'project_id' => $projectA->id,
                'asset_id' => $assetB->id,
                'created_at' => now(),
            ]);
        });

        // 3. Cross-workspace brand_assets link must be rejected by MySQL composite FK.
        $this->assertMySqlForeignKeyRejection(function () use ($wsA, $kitA, $assetB): void {
            DB::table('brand_assets')->insert([
                'workspace_id' => $wsA->id,
                'brand_kit_id' => $kitA->id,
                'asset_id' => $assetB->id,
                'created_at' => now(),
            ]);
        });

        // 4. Pointing assetA.current_version_id to assetB's version must be rejected by MySQL same-asset FK.
        $this->assertMySqlForeignKeyRejection(function () use ($assetA, $assetB): void {
            DB::table('assets')
                ->where('id', $assetA->id)
                ->update(['current_version_id' => $assetB->current_version_id]);
        });

        // 5. Inserting an asset_version whose parent_version_id belongs to another asset must be rejected by MySQL.
        $this->assertMySqlForeignKeyRejection(function () use ($wsA, $assetA, $assetB): void {
            DB::table('asset_versions')->insert([
                'asset_id' => $assetA->id,
                'workspace_id' => $wsA->id,
                'parent_version_id' => $assetB->current_version_id,
                'version_no' => 99,
                'storage_disk' => 'local',
                'storage_key' => 'workspaces/test/invalid.md',
                'original_filename' => 'invalid.md',
                'mime_type' => 'text/markdown',
                'size_bytes' => 5,
                'checksum_sha256' => hash('sha256', 'hello'),
                'created_at' => now(),
            ]);
        });

        // 6. Deleting an asset while still referenced in project_assets must be rejected by MySQL RESTRICT.
        app(AssetService::class)->linkToProject($projectA, $assetA, $userA);

        $this->assertMySqlForeignKeyRejection(function () use ($assetA): void {
            DB::table('assets')->where('id', $assetA->id)->delete();
        });
    }

    private function assertMySqlForeignKeyRejection(callable $callback): void
    {
        try {
            $callback();
            $this->fail('Expected MySQL integrity constraint violation (SQLSTATE 23000).');
        } catch (QueryException $e) {
            $this->assertSame('23000', $e->getCode());
        }
    }
}
