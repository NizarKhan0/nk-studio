<?php

namespace App\Http\Controllers;

use App\Services\FeatureFlagService;
use Illuminate\Http\Response;

/**
 * Backend-gated studio entry point ensuring disabled studios return 403 when accessed directly (T07).
 */
class StudioPlaceholderController extends Controller
{
    public function __construct(
        private readonly FeatureFlagService $features,
    ) {}

    public function show(string $studio): Response
    {
        $this->features->assertEnabled($studio);

        $studios = $this->features->allStudios();
        $meta = $studios[$studio] ?? ['name' => $studio, 'summary' => ''];

        return response($meta['name'].' is enabled.');
    }
}
