<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Immutable version snapshot of an Asset stored on private disk with SHA-256 verification (BR03).
 *
 * @property int $id
 * @property int $asset_id
 * @property int $workspace_id
 * @property int|null $parent_version_id
 * @property int $version_no
 * @property string $storage_disk
 * @property string $storage_key
 * @property string $original_filename
 * @property string $mime_type
 * @property int $size_bytes
 * @property string $checksum_sha256
 * @property int|null $generation_id
 * @property array<string, mixed>|null $metadata
 * @property Carbon $created_at
 * @property-read Asset $asset
 * @property-read Workspace $workspace
 * @property-read AssetVersion|null $parentVersion
 */
#[Fillable([
    'asset_id',
    'workspace_id',
    'parent_version_id',
    'version_no',
    'storage_disk',
    'storage_key',
    'original_filename',
    'mime_type',
    'size_bytes',
    'checksum_sha256',
    'generation_id',
    'metadata',
])]
class AssetVersion extends Model
{
    public const ?string UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'version_no' => 'integer',
            'size_bytes' => 'integer',
            'metadata' => 'array',
            'created_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Asset, $this>
     */
    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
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
    public function parentVersion(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_version_id');
    }

    public function isRasterImage(): bool
    {
        return in_array($this->mime_type, ['image/png', 'image/jpeg', 'image/webp'], true);
    }

    public function isPlainText(): bool
    {
        return in_array($this->mime_type, ['text/plain', 'text/markdown'], true);
    }

    public function humanSize(): string
    {
        if ($this->size_bytes < 1024) {
            return "{$this->size_bytes} B";
        }

        if ($this->size_bytes < 1048576) {
            return number_format($this->size_bytes / 1024, 1).' KB';
        }

        return number_format($this->size_bytes / 1048576, 2).' MB';
    }
}
