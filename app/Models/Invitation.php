<?php

namespace App\Models;

use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Single-use expiring invitation storing only the SHA-256 hash of its redemption token (T03).
 *
 * @property int $id
 * @property string $email
 * @property string $token_hash
 * @property UserRole $role
 * @property int $invited_by
 * @property Carbon $expires_at
 * @property Carbon|null $redeemed_at
 * @property int|null $redeemed_by_user_id
 * @property Carbon|null $revoked_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User $inviter
 * @property-read User|null $redeemedBy
 */
#[Fillable([
    'email',
    'token_hash',
    'role',
    'invited_by',
    'expires_at',
    'redeemed_at',
    'redeemed_by_user_id',
    'revoked_at',
])]
class Invitation extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'role' => UserRole::class,
            'expires_at' => 'datetime',
            'redeemed_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function inviter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function redeemedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'redeemed_by_user_id');
    }

    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }

    public function isRedeemed(): bool
    {
        return $this->redeemed_at !== null;
    }

    public function isRevoked(): bool
    {
        return $this->revoked_at !== null;
    }

    public function isUsable(): bool
    {
        return ! $this->isExpired() && ! $this->isRedeemed() && ! $this->isRevoked();
    }

    public function statusLabel(): string
    {
        if ($this->isRedeemed()) {
            return 'Redeemed';
        }

        if ($this->isRevoked()) {
            return 'Revoked';
        }

        if ($this->isExpired()) {
            return 'Expired';
        }

        return 'Pending';
    }
}
