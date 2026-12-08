<?php

namespace App\Data;

use App\Enums\AssetType;

readonly class ValidatedUpload
{
    public function __construct(
        public string $mimeType,
        public string $extension,
        public string $sanitizedFilename,
        public int $sizeBytes,
        public string $checksumSha256,
        public AssetType $detectedAssetType,
    ) {}
}
