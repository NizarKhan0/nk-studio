<?php

namespace App\Services;

use App\Models\AuditEvent;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Model;

/**
 * Records append-only, secret-redacted security and lifecycle audit events (SECURITY / BR10).
 */
class AuditService
{
    /** @var list<string> */
    private const array REDACTED_KEYS = [
        'password',
        'password_confirmation',
        'token',
        'plain_token',
        'token_hash',
        'secret',
        'api_key',
        'authorization',
        'cookie',
    ];

    /**
     * @param  array<string, mixed>  $metadata
     */
    public function record(
        string $action,
        ?Workspace $workspace = null,
        ?User $actor = null,
        ?Model $target = null,
        array $metadata = [],
        ?string $ipAddress = null,
    ): AuditEvent {
        $targetKey = $target?->getKey();

        return AuditEvent::query()->create([
            'workspace_id' => $workspace?->id,
            'actor_user_id' => $actor?->id,
            'action' => $action,
            'target_type' => $target !== null ? $target::class : null,
            'target_id' => is_numeric($targetKey) ? (int) $targetKey : null,
            'metadata' => $this->redact($metadata),
            'ip_address' => $ipAddress ?? request()->ip(),
        ]);
    }

    /**
     * Recursively redact sensitive keys so credentials or tokens never enter audit metadata.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function redact(array $data): array
    {
        $sanitized = [];

        foreach ($data as $key => $value) {
            $normalized = strtolower((string) $key);

            if (in_array($normalized, self::REDACTED_KEYS, true)) {
                $sanitized[$key] = '[REDACTED]';

                continue;
            }

            if (is_array($value)) {
                /** @var array<string, mixed> $nested */
                $nested = $value;
                $sanitized[$key] = $this->redact($nested);

                continue;
            }

            $sanitized[$key] = $value;
        }

        return $sanitized;
    }
}
