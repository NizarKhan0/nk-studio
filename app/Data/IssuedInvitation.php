<?php

namespace App\Data;

use App\Models\Invitation;

readonly class IssuedInvitation
{
    public function __construct(
        public Invitation $invitation,
        public string $plainToken,
    ) {}
}
