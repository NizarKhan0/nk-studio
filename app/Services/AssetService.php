<?php

namespace App\Services;

use App\Data\AssetMeta;
use App\Data\ManualAssetData;
use App\Enums\AssetSource;
use App\Enums\AssetStatus;
use App\Enums\AssetType;
use App\Exceptions\AssetInUseException;
use App\Exceptions\CrossWorkspaceException;
use App\Models\Asset;
use App\Models\AssetVersion;
use App\Models\BrandKit;
use App\Models\Project;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Owns private asset persistence, immutable versioning, free version restoration, linking and safe downloads.
 *
 * Invariants:
 * - Every blob is written to the private `local` disk (`storage/app/private`) under a random UUID key.
 * - `asset_versions` rows are immutable once created; restore only updates `assets.current_version_id` (BR03).
 * - Unlinking from a project/brand kit never deletes shared assets; deleting refuses referenced assets (BR12).
 */
class AssetService
{
    public const string PRIVATE_DISK = 'local';

    public function __construct(
        private readonly UploadValidator $uploadValidator,
        private readonly AuditService $audit,
    ) {}

    public function uploadReference(
        Workspace $workspace,
        UploadedFile $file,
        AssetMeta $meta,
        User $actor,
    ): Asset {
        if ($meta->project !== null && $meta->project->workspace_id !== $workspace->id) {
            throw new CrossWorkspaceException('Target project does not belong to this workspace.');
        }

        $validated = $this->uploadValidator->validate($file);
        $title = $meta->title !== null && trim($meta->title) !== ''
            ? trim($meta->title)
            : pathinfo($validated->sanitizedFilename, PATHINFO_FILENAME);

        $storageKey = $this->generateStorageKey($workspace, $validated->extension);
        $rawContents = $file->get();

        if (! is_string($rawContents)) {
            throw new \RuntimeException('Failed to read validated upload contents.');
        }

        Storage::disk(self::PRIVATE_DISK)->put($storageKey, $rawContents);

        try {
            return DB::transaction(function () use ($workspace, $validated, $title, $meta, $storageKey, $actor): Asset {
                $asset = Asset::query()->create([
                    'workspace_id' => $workspace->id,
                    'type' => $meta->type ?? $validated->detectedAssetType,
                    'source' => AssetSource::Upload,
                    'title' => $title,
                    'current_version_id' => null,
                    'status' => AssetStatus::Active,
                ]);

                $version = AssetVersion::query()->create([
                    'asset_id' => $asset->id,
                    'workspace_id' => $workspace->id,
                    'parent_version_id' => null,
                    'version_no' => 1,
                    'storage_disk' => self::PRIVATE_DISK,
                    'storage_key' => $storageKey,
                    'original_filename' => $validated->sanitizedFilename,
                    'mime_type' => $validated->mimeType,
                    'size_bytes' => $validated->sizeBytes,
                    'checksum_sha256' => $validated->checksumSha256,
                    'metadata' => ['origin' => 'upload'],
                ]);

                $asset->update(['current_version_id' => $version->id]);

                if ($meta->project !== null) {
                    $this->attachToProjectInternal($meta->project, $asset, $meta->referenceRole);
                }

                $this->audit->record(
                    action: 'asset.uploaded',
                    workspace: $workspace,
                    actor: $actor,
                    target: $asset,
                    metadata: [
                        'version_no' => 1,
                        'mime_type' => $validated->mimeType,
                        'size_bytes' => $validated->sizeBytes,
                        'project_id' => $meta->project?->id,
                    ],
                );

                return $asset->load('currentVersion');
            });
        } catch (\Throwable $e) {
            Storage::disk(self::PRIVATE_DISK)->delete($storageKey);

            throw $e;
        }
    }

    /**
     * Quick Create manual note or creative brief stored as an immutable UTF-8 Markdown artifact (BR02/T11).
     */
    public function createManualAsset(
        Workspace $workspace,
        ManualAssetData $data,
        User $actor,
    ): Asset {
        if ($data->project !== null && $data->project->workspace_id !== $workspace->id) {
            throw new CrossWorkspaceException('Target project does not belong to this workspace.');
        }

        $assetType = $data->type->isTextEditable() ? $data->type : AssetType::Note;
        $title = trim($data->title);
        $content = str_replace("\r\n", "\n", $data->content);
        $slug = Str::slug($title) ?: 'creation';
        $filename = Str::limit($slug, 100, '').'.md';
        $storageKey = $this->generateStorageKey($workspace, 'md');

        Storage::disk(self::PRIVATE_DISK)->put($storageKey, $content);

        try {
            return DB::transaction(function () use ($workspace, $assetType, $title, $content, $filename, $storageKey, $data, $actor): Asset {
                $asset = Asset::query()->create([
                    'workspace_id' => $workspace->id,
                    'type' => $assetType,
                    'source' => AssetSource::Manual,
                    'title' => $title,
                    'current_version_id' => null,
                    'status' => AssetStatus::Active,
                ]);

                $version = AssetVersion::query()->create([
                    'asset_id' => $asset->id,
                    'workspace_id' => $workspace->id,
                    'parent_version_id' => null,
                    'version_no' => 1,
                    'storage_disk' => self::PRIVATE_DISK,
                    'storage_key' => $storageKey,
                    'original_filename' => $filename,
                    'mime_type' => 'text/markdown',
                    'size_bytes' => strlen($content),
                    'checksum_sha256' => hash('sha256', $content),
                    'metadata' => ['origin' => 'manual'],
                ]);

                $asset->update(['current_version_id' => $version->id]);

                if ($data->project !== null) {
                    $this->attachToProjectInternal($data->project, $asset, 'creation');
                }

                $this->audit->record(
                    action: 'asset.created_manual',
                    workspace: $workspace,
                    actor: $actor,
                    target: $asset,
                    metadata: [
                        'type' => $assetType->value,
                        'version_no' => 1,
                        'project_id' => $data->project?->id,
                    ],
                );

                return $asset->load('currentVersion');
            });
        } catch (\Throwable $e) {
            Storage::disk(self::PRIVATE_DISK)->delete($storageKey);

            throw $e;
        }
    }

    /**
     * Append a new immutable text version to an existing manual note/brief without altering previous versions.
     */
    public function createVersionFromText(Asset $asset, string $content, User $actor): AssetVersion
    {
        $workspace = $asset->workspace;
        $normalized = str_replace("\r\n", "\n", $content);
        $slug = Str::slug($asset->title) ?: 'creation';
        $storageKey = $this->generateStorageKey($workspace, 'md');

        Storage::disk(self::PRIVATE_DISK)->put($storageKey, $normalized);

        try {
            return DB::transaction(function () use ($asset, $workspace, $normalized, $slug, $storageKey, $actor): AssetVersion {
                /** @var Asset $lockedAsset */
                $lockedAsset = Asset::query()->whereKey($asset->id)->lockForUpdate()->firstOrFail();
                $nextVersionNo = ((int) AssetVersion::query()->where('asset_id', $lockedAsset->id)->max('version_no')) + 1;

                $version = AssetVersion::query()->create([
                    'asset_id' => $lockedAsset->id,
                    'workspace_id' => $workspace->id,
                    'parent_version_id' => $lockedAsset->current_version_id,
                    'version_no' => $nextVersionNo,
                    'storage_disk' => self::PRIVATE_DISK,
                    'storage_key' => $storageKey,
                    'original_filename' => Str::limit($slug, 100, '')."-v{$nextVersionNo}.md",
                    'mime_type' => 'text/markdown',
                    'size_bytes' => strlen($normalized),
                    'checksum_sha256' => hash('sha256', $normalized),
                    'metadata' => ['origin' => 'manual_revision'],
                ]);

                $lockedAsset->update(['current_version_id' => $version->id]);

                $this->audit->record(
                    action: 'asset.version_created',
                    workspace: $workspace,
                    actor: $actor,
                    target: $lockedAsset,
                    metadata: ['version_no' => $nextVersionNo, 'version_id' => $version->id],
                );

                return $version;
            });
        } catch (\Throwable $e) {
            Storage::disk(self::PRIVATE_DISK)->delete($storageKey);

            throw $e;
        }
    }

    /**
     * Append a new immutable file version from a validated upload, preserving all prior versions (BR03).
     */
    public function createVersionFromUpload(Asset $asset, UploadedFile $file, User $actor): AssetVersion
    {
        $workspace = $asset->workspace;
        $validated = $this->uploadValidator->validate($file);
        $storageKey = $this->generateStorageKey($workspace, $validated->extension);
        $rawContents = $file->get();

        if (! is_string($rawContents)) {
            throw new \RuntimeException('Failed to read validated upload contents.');
        }

        Storage::disk(self::PRIVATE_DISK)->put($storageKey, $rawContents);

        try {
            return DB::transaction(function () use ($asset, $workspace, $validated, $storageKey, $actor): AssetVersion {
                /** @var Asset $lockedAsset */
                $lockedAsset = Asset::query()->whereKey($asset->id)->lockForUpdate()->firstOrFail();
                $nextVersionNo = ((int) AssetVersion::query()->where('asset_id', $lockedAsset->id)->max('version_no')) + 1;

                $version = AssetVersion::query()->create([
                    'asset_id' => $lockedAsset->id,
                    'workspace_id' => $workspace->id,
                    'parent_version_id' => $lockedAsset->current_version_id,
                    'version_no' => $nextVersionNo,
                    'storage_disk' => self::PRIVATE_DISK,
                    'storage_key' => $storageKey,
                    'original_filename' => $validated->sanitizedFilename,
                    'mime_type' => $validated->mimeType,
                    'size_bytes' => $validated->sizeBytes,
                    'checksum_sha256' => $validated->checksumSha256,
                    'metadata' => ['origin' => 'upload_revision'],
                ]);

                $lockedAsset->update(['current_version_id' => $version->id]);

                $this->audit->record(
                    action: 'asset.version_created',
                    workspace: $workspace,
                    actor: $actor,
                    target: $lockedAsset,
                    metadata: ['version_no' => $nextVersionNo, 'version_id' => $version->id],
                );

                return $version;
            });
        } catch (\Throwable $e) {
            Storage::disk(self::PRIVATE_DISK)->delete($storageKey);

            throw $e;
        }
    }

    /**
     * Non-destructively restores an earlier version by updating `current_version_id` only (BR03).
     */
    public function restoreVersion(Asset $asset, AssetVersion $version, User $actor): Asset
    {
        if ($version->asset_id !== $asset->id || $version->workspace_id !== $asset->workspace_id) {
            throw new CrossWorkspaceException('Cannot restore a version that does not belong to this asset.');
        }

        return DB::transaction(function () use ($asset, $version, $actor): Asset {
            $previousVersionId = $asset->current_version_id;
            $asset->update(['current_version_id' => $version->id]);

            $this->audit->record(
                action: 'asset.version_restored',
                workspace: $asset->workspace,
                actor: $actor,
                target: $asset,
                metadata: [
                    'from_version_id' => $previousVersionId,
                    'to_version_id' => $version->id,
                    'to_version_no' => $version->version_no,
                ],
            );

            return $asset->refresh()->load('currentVersion');
        });
    }

    public function linkToProject(Project $project, Asset $asset, User $actor, ?string $role = null): void
    {
        if ($project->workspace_id !== $asset->workspace_id) {
            throw new CrossWorkspaceException('Cannot link assets across workspaces.');
        }

        DB::transaction(function () use ($project, $asset, $actor, $role): void {
            $this->attachToProjectInternal($project, $asset, $role);

            $this->audit->record(
                action: 'project.asset_linked',
                workspace: $project->workspace,
                actor: $actor,
                target: $project,
                metadata: ['asset_id' => $asset->id, 'reference_role' => $role],
            );
        });
    }

    /**
     * Removes only the project link; the underlying shared asset remains intact in My Creations (BR12).
     */
    public function unlinkFromProject(Project $project, Asset $asset, User $actor): void
    {
        if ($project->workspace_id !== $asset->workspace_id) {
            throw new CrossWorkspaceException('Cannot unlink assets across workspaces.');
        }

        DB::transaction(function () use ($project, $asset, $actor): void {
            $project->assets()->detach($asset->id);

            $this->audit->record(
                action: 'project.asset_unlinked',
                workspace: $project->workspace,
                actor: $actor,
                target: $project,
                metadata: ['asset_id' => $asset->id],
            );
        });
    }

    public function linkToBrandKit(BrandKit $brandKit, Asset $asset, User $actor, ?string $role = null): void
    {
        if ($brandKit->workspace_id !== $asset->workspace_id) {
            throw new CrossWorkspaceException('Cannot link assets across workspaces.');
        }

        DB::transaction(function () use ($brandKit, $asset, $actor, $role): void {
            DB::table('brand_assets')->updateOrInsert(
                ['brand_kit_id' => $brandKit->id, 'asset_id' => $asset->id],
                [
                    'workspace_id' => $brandKit->workspace_id,
                    'reference_role' => $role,
                    'created_at' => now(),
                ]
            );

            $this->audit->record(
                action: 'brand_kit.asset_linked',
                workspace: $brandKit->workspace,
                actor: $actor,
                target: $brandKit,
                metadata: ['asset_id' => $asset->id, 'reference_role' => $role],
            );
        });
    }

    public function unlinkFromBrandKit(BrandKit $brandKit, Asset $asset, User $actor): void
    {
        if ($brandKit->workspace_id !== $asset->workspace_id) {
            throw new CrossWorkspaceException('Cannot unlink assets across workspaces.');
        }

        DB::transaction(function () use ($brandKit, $asset, $actor): void {
            $brandKit->assets()->detach($asset->id);

            $this->audit->record(
                action: 'brand_kit.asset_unlinked',
                workspace: $brandKit->workspace,
                actor: $actor,
                target: $brandKit,
                metadata: ['asset_id' => $asset->id],
            );
        });
    }

    /**
     * Reference-safe asset deletion: blocks deletion if linked to any project or Brand Kit (BR12).
     */
    public function deleteAsset(Asset $asset, User $actor): void
    {
        $projectCount = $asset->projects()->count();
        $brandCount = $asset->brandKits()->count();

        if ($projectCount > 0 || $brandCount > 0) {
            throw new AssetInUseException(
                "Asset is still linked to {$projectCount} project(s) and {$brandCount} Brand Kit(s). Unlink it before deleting."
            );
        }

        $workspace = $asset->workspace;
        $assetId = $asset->id;
        $title = $asset->title;

        /** @var list<array{disk: string, key: string}> $blobsToRemove */
        $blobsToRemove = [];

        DB::transaction(function () use ($asset, $workspace, $assetId, $title, $actor, &$blobsToRemove): void {
            $versions = AssetVersion::query()
                ->where('asset_id', $asset->id)
                ->orderByDesc('version_no')
                ->get();

            foreach ($versions as $version) {
                $blobsToRemove[] = [
                    'disk' => $version->storage_disk,
                    'key' => $version->storage_key,
                ];
            }

            // Release self-referential and circular pointers cleanly before deleting rows.
            $asset->update(['current_version_id' => null]);

            AssetVersion::query()
                ->where('asset_id', $asset->id)
                ->update(['parent_version_id' => null]);

            AssetVersion::query()
                ->where('asset_id', $asset->id)
                ->delete();

            $asset->delete();

            $this->audit->record(
                action: 'asset.deleted',
                workspace: $workspace,
                actor: $actor,
                metadata: ['asset_id' => $assetId, 'title' => $title, 'versions_removed' => count($blobsToRemove)],
            );
        });

        foreach ($blobsToRemove as $blob) {
            Storage::disk($blob['disk'])->delete($blob['key']);
        }
    }

    public function readTextContent(AssetVersion $version): string
    {
        if (! $version->isPlainText()) {
            return '';
        }

        $disk = Storage::disk($version->storage_disk);

        if (! $disk->exists($version->storage_key)) {
            return '';
        }

        return (string) $disk->get($version->storage_key);
    }

    /**
     * Streams an authorized private file with nosniff, strict CSP and sanitized Content-Disposition.
     */
    public function streamDownload(AssetVersion $version, User $actor, bool $inline = false): StreamedResponse
    {
        $disk = Storage::disk($version->storage_disk);

        if (! $disk->exists($version->storage_key)) {
            throw new NotFoundHttpException('Stored asset file could not be found.');
        }

        $dispositionType = ($inline && $version->isRasterImage()) ? 'inline' : 'attachment';
        $safeFilename = str_replace(['"', '\\', "\r", "\n"], '', $version->original_filename);

        if (! $inline) {
            $this->audit->record(
                action: 'asset.downloaded',
                workspace: $version->workspace,
                actor: $actor,
                target: $version->asset,
                metadata: ['version_id' => $version->id, 'version_no' => $version->version_no],
            );
        }

        return $disk->response($version->storage_key, $safeFilename, [
            'Content-Type' => $version->mime_type,
            'Content-Disposition' => "{$dispositionType}; filename=\"{$safeFilename}\"",
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    private function attachToProjectInternal(Project $project, Asset $asset, ?string $role): void
    {
        DB::table('project_assets')->updateOrInsert(
            ['project_id' => $project->id, 'asset_id' => $asset->id],
            [
                'workspace_id' => $project->workspace_id,
                'reference_role' => $role,
                'created_at' => now(),
            ]
        );
    }

    private function generateStorageKey(Workspace $workspace, string $extension): string
    {
        $uuid = (string) Str::uuid();

        return "workspaces/{$workspace->id}/assets/{$uuid}.{$extension}";
    }
}
