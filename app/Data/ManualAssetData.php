<?php

namespace App\Data;

use App\Enums\AssetType;
use App\Models\Project;

readonly class ManualAssetData
{
    public function __construct(
        public string $title,
        public string $content,
        public AssetType $type = AssetType::Note,
        public ?Project $project = null,
    ) {}
}
