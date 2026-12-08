<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('workspaces', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('owner_id')->constrained('users')->restrictOnDelete();
            $table->string('type', 20)->default('personal');
            $table->string('name', 120);
            $table->string('status', 20)->default('active');
            $table->timestamps();

            $table->unique(['owner_id', 'type'], 'workspaces_owner_type_unique');
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('workspaces');
    }
};
