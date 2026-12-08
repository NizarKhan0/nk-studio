<?php

namespace App\Services;

use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Enforces config-based feature flags keeping unfinished AI studios disabled until accepted (T07).
 */
class FeatureFlagService
{
    public function isEnabled(string $studio): bool
    {
        $config = config("features.studios.{$studio}");

        if (! is_array($config)) {
            return false;
        }

        return (bool) ($config['enabled'] ?? false);
    }

    /**
     * Abort with 403 whenever a caller attempts to invoke a disabled or unknown studio.
     */
    public function assertEnabled(string $studio): void
    {
        if (! $this->isEnabled($studio)) {
            throw new HttpException(403, "Studio [{$studio}] is currently disabled.");
        }
    }

    /**
     * @return array<string, array{enabled: bool, name: string, summary: string, target_wp: string}>
     */
    public function allStudios(): array
    {
        $studios = config('features.studios', []);

        if (! is_array($studios)) {
            return [];
        }

        $result = [];

        foreach ($studios as $key => $entry) {
            if (! is_string($key) || ! is_array($entry)) {
                continue;
            }

            $result[$key] = [
                'enabled' => (bool) ($entry['enabled'] ?? false),
                'name' => (string) ($entry['name'] ?? $key),
                'summary' => (string) ($entry['summary'] ?? ''),
                'target_wp' => (string) ($entry['target_wp'] ?? ''),
            ];
        }

        return $result;
    }
}
