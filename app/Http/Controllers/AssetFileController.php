<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\AssetVersion;
use App\Models\User;
use App\Services\AssetService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Policy-authorized private file download and raster preview endpoints (SECURITY).
 *
 * Verifies both workspace ownership (`AssetPolicy::download`) and same-asset version membership
 * before streaming any bytes from private storage.
 */
class AssetFileController extends Controller
{
    public function __construct(
        private readonly AssetService $assets,
    ) {}

    public function download(Request $request, Asset $asset, ?AssetVersion $version = null): StreamedResponse
    {
        /** @var User $user */
        $user = $request->user();
        Gate::forUser($user)->authorize('download', $asset);

        $resolvedVersion = $this->resolveVersion($asset, $version);

        return $this->assets->streamDownload($resolvedVersion, $user, inline: false);
    }

    public function preview(Request $request, Asset $asset, ?AssetVersion $version = null): StreamedResponse
    {
        /** @var User $user */
        $user = $request->user();
        Gate::forUser($user)->authorize('view', $asset);

        $resolvedVersion = $this->resolveVersion($asset, $version);

        return $this->assets->streamDownload($resolvedVersion, $user, inline: true);
    }

    private function resolveVersion(Asset $asset, ?AssetVersion $version): AssetVersion
    {
        if ($version !== null) {
            if ($version->asset_id !== $asset->id || $version->workspace_id !== $asset->workspace_id) {
                abort(404);
            }

            return $version;
        }

        $current = $asset->currentVersion;

        if ($current === null) {
            abort(404);
        }

        return $current;
    }
}
