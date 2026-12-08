<?php

namespace App\Data;

use App\Enums\AssetType;
use App\Models\Project;

readonly class AssetMeta
{
    public function __construct(
        public ?string $title = null,
        public ?AssetType $type = null,
        public ?Project $project = null,
        public ?string $referenceRole = null,
    ) {}
}
