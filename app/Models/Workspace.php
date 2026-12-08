<?php

namespace App\Models;

use App\Enums\WorkspaceStatus;
use App\Enums\WorkspaceType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Isolated tenancy boundary owning all private creative resources (BR01).
 *
 * @property int $id
 * @property int $owner_id
 * @property WorkspaceType $type
 * @property string $name
 * @property WorkspaceStatus $status
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User $owner
 */
#[Fillable(['owner_id', 'type', 'name', 'status'])]
class Workspace extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => WorkspaceType::class,
            'status' => WorkspaceStatus::class,
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /**
     * @return HasMany<Project, $this>
     */
    public function projects(): HasMany
    {
        return $this->hasMany(Project::class);
    }

    /**
     * @return HasMany<BrandKit, $this>
     */
    public function brandKits(): HasMany
    {
        return $this->hasMany(BrandKit::class);
    }

    /**
     * @return HasMany<Asset, $this>
     */
    public function assets(): HasMany
    {
        return $this->hasMany(Asset::class);
    }

    /**
     * @return HasMany<AuditEvent, $this>
     */
    public function auditEvents(): HasMany
    {
        return $this->hasMany(AuditEvent::class);
    }

    public function isOwnedBy(User $user): bool
    {
        return $this->owner_id === $user->id && $this->status === WorkspaceStatus::Active;
    }
}
