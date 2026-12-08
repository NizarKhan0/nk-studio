<?php

namespace App\Http\Middleware;

use App\Services\FeatureFlagService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Backend enforcement preventing direct URL or action bypass of disabled studios (T07).
 */
class EnsureFeatureEnabled
{
    public function __construct(
        private readonly FeatureFlagService $features,
    ) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next, ?string $feature = null): Response
    {
        $resolvedFeature = $feature ?? (string) $request->route('studio', '');

        $this->features->assertEnabled($resolvedFeature);

        return $next($request);
    }
}
