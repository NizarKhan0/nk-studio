<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assets', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('workspace_id')->constrained('workspaces')->restrictOnDelete();
            $table->string('type', 32);
            $table->string('source', 24);
            $table->string('title', 180);
            $table->unsignedBigInteger('current_version_id')->nullable();
            $table->string('status', 20)->default('active');
            $table->timestamps();

            $table->unique(['id', 'workspace_id'], 'assets_id_workspace_unique');
            $table->index(['workspace_id', 'status', 'created_at']);
            $table->index(['workspace_id', 'type']);
        });

        Schema::create('asset_versions', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('asset_id');
            $table->unsignedBigInteger('workspace_id');
            $table->unsignedBigInteger('parent_version_id')->nullable();
            $table->unsignedInteger('version_no');
            $table->string('storage_disk', 32)->default('local');
            $table->string('storage_key', 255);
            $table->string('original_filename', 255);
            $table->string('mime_type', 120);
            $table->unsignedBigInteger('size_bytes');
            $table->char('checksum_sha256', 64);
            $table->unsignedBigInteger('generation_id')->nullable()->index();
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['asset_id', 'version_no'], 'asset_versions_asset_version_no_unique');
            $table->unique(['id', 'asset_id'], 'asset_versions_id_asset_unique');
            $table->index(['workspace_id', 'created_at']);

            // Guarantees every version shares the same workspace as its parent asset.
            $table->foreign(['asset_id', 'workspace_id'], 'asset_versions_asset_workspace_fk')
                ->references(['id', 'workspace_id'])
                ->on('assets')
                ->restrictOnDelete();

            // Guarantees parent_version_id (when set) belongs to the exact same asset.
            $table->foreign(['parent_version_id', 'asset_id'], 'asset_versions_parent_same_asset_fk')
                ->references(['id', 'asset_id'])
                ->on('asset_versions')
                ->restrictOnDelete();
        });

        // Guarantees current_version_id (when set) points to a version of the exact same asset.
        Schema::table('assets', function (Blueprint $table): void {
            $table->foreign(['current_version_id', 'id'], 'assets_current_version_same_asset_fk')
                ->references(['id', 'asset_id'])
                ->on('asset_versions')
                ->restrictOnDelete();
        });

        Schema::create('project_assets', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('workspace_id');
            $table->unsignedBigInteger('project_id');
            $table->unsignedBigInteger('asset_id');
            $table->string('reference_role', 40)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['project_id', 'asset_id'], 'project_assets_unique_pair');
            $table->index(['workspace_id', 'asset_id']);

            // Deleting a project removes only links, preserving shared assets (BR12).
            $table->foreign(['project_id', 'workspace_id'], 'project_assets_project_workspace_fk')
                ->references(['id', 'workspace_id'])
                ->on('projects')
                ->cascadeOnDelete();

            // Prevents deleting an asset while still referenced by a project (BR12).
            $table->foreign(['asset_id', 'workspace_id'], 'project_assets_asset_workspace_fk')
                ->references(['id', 'workspace_id'])
                ->on('assets')
                ->restrictOnDelete();
        });

        Schema::create('brand_assets', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('workspace_id');
            $table->unsignedBigInteger('brand_kit_id');
            $table->unsignedBigInteger('asset_id');
            $table->string('reference_role', 40)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['brand_kit_id', 'asset_id'], 'brand_assets_unique_pair');
            $table->index(['workspace_id', 'asset_id']);

            $table->foreign(['brand_kit_id', 'workspace_id'], 'brand_assets_brand_workspace_fk')
                ->references(['id', 'workspace_id'])
                ->on('brand_kits')
                ->cascadeOnDelete();

            $table->foreign(['asset_id', 'workspace_id'], 'brand_assets_asset_workspace_fk')
                ->references(['id', 'workspace_id'])
                ->on('assets')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('brand_assets');
        Schema::dropIfExists('project_assets');

        Schema::table('assets', function (Blueprint $table): void {
            $table->dropForeign('assets_current_version_same_asset_fk');
        });

        Schema::dropIfExists('asset_versions');
        Schema::dropIfExists('assets');
    }
};
