<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('brand_kits', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('workspace_id')->constrained('workspaces')->restrictOnDelete();
            $table->string('name', 120);
            $table->json('identity')->nullable();
            $table->json('voice')->nullable();
            $table->json('facts')->nullable();
            $table->timestamps();

            $table->unique(['id', 'workspace_id'], 'brand_kits_id_workspace_unique');
            $table->index(['workspace_id', 'created_at']);
        });

        Schema::create('projects', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('workspace_id')->constrained('workspaces')->restrictOnDelete();
            $table->unsignedBigInteger('brand_kit_id')->nullable();
            $table->string('name', 140);
            $table->text('objective')->nullable();
            $table->string('status', 20)->default('active');
            $table->timestamps();

            $table->unique(['id', 'workspace_id'], 'projects_id_workspace_unique');
            $table->index(['workspace_id', 'status', 'created_at']);

            // Composite FK enforces that any linked brand kit belongs to the exact same workspace.
            // Uses RESTRICT (MySQL rejects SET NULL when workspace_id is NOT NULL); BrandKitService unlinks before delete.
            $table->foreign(['brand_kit_id', 'workspace_id'], 'projects_brand_kit_workspace_fk')
                ->references(['id', 'workspace_id'])
                ->on('brand_kits')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('projects');
        Schema::dropIfExists('brand_kits');
    }
};
