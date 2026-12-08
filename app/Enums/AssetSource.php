<?php

namespace App\Enums;

enum AssetSource: string
{
    case Manual = 'manual';
    case Upload = 'upload';
    case Generated = 'generated';
}
