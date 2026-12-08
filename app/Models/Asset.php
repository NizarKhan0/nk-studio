<?php

namespace App\Models;

use App\Enums\AssetSource;
use App\Enums\AssetStatus;
use App\Enums\AssetType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Private workspace-owned creative asset whose immutable revisions live in `asset_versions` (BR03).
 *
 * @property int $id
 * @property int $workspace_id
 * @property AssetType $type
 * @property AssetSource $source
 * @property string $title
 * @property int|null $current_version_id
 * @property AssetStatus $status
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Workspace $workspace
 * @property-read AssetVersion|null $currentVersion
 */
#[Fillable(['workspace_id', 'type', 'source', 'title', 'current_version_id', 'status'])]
class Asset extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => AssetType::class,
            'source' => AssetSource::class,
            'status' => AssetStatus::class,
        ];
    }

    /**
     * @return BelongsTo<Workspace, $this>
     */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    /**
     * @return BelongsTo<AssetVersion, $this>
     */
    public function currentVersion(): BelongsTo
    {
        return $this->belongsTo(AssetVersion::class, 'current_version_id');
    }

    /**
     * @return HasMany<AssetVersion, $this>
     */
    public function versions(): HasMany
    {
        return $this->hasMany(AssetVersion::class)->orderByDesc('version_no');
    }

    /**
     * @return BelongsToMany<Project, $this>
     */
    public function projects(): BelongsToMany
    {
        return $this->belongsToMany(Project::class, 'project_assets')
            ->withPivot(['workspace_id', 'reference_role', 'created_at']);
    }

    /**
     * @return BelongsToMany<BrandKit, $this>
     */
    public function brandKits(): BelongsToMany
    {
        return $this->belongsToMany(BrandKit::class, 'brand_assets')
            ->withPivot(['workspace_id', 'reference_role', 'created_at']);
    }
}
