<?php

namespace App\Models;

use App\Enums\ProjectStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;

/**
 * Optional workspace-scoped container grouping related creations and an optional Brand Kit (BR02).
 *
 * @property int $id
 * @property int $workspace_id
 * @property int|null $brand_kit_id
 * @property string $name
 * @property string|null $objective
 * @property ProjectStatus $status
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Workspace $workspace
 * @property-read BrandKit|null $brandKit
 */
#[Fillable(['workspace_id', 'brand_kit_id', 'name', 'objective', 'status'])]
class Project extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ProjectStatus::class,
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
     * @return BelongsTo<BrandKit, $this>
     */
    public function brandKit(): BelongsTo
    {
        return $this->belongsTo(BrandKit::class);
    }

    /**
     * @return BelongsToMany<Asset, $this>
     */
    public function assets(): BelongsToMany
    {
        return $this->belongsToMany(Asset::class, 'project_assets')
            ->withPivot(['workspace_id', 'reference_role', 'created_at']);
    }
}
