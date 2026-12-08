<?php

namespace App\Enums;

enum AssetType: string
{
    case Note = 'note';
    case Brief = 'brief';
    case Image = 'image';
    case Document = 'document';
    case Reference = 'reference';

    public function label(): string
    {
        return match ($this) {
            self::Note => 'Note',
            self::Brief => 'Brief',
            self::Image => 'Image',
            self::Document => 'Document',
            self::Reference => 'Reference',
        };
    }

    public function isTextEditable(): bool
    {
        return $this === self::Note || $this === self::Brief;
    }
}
