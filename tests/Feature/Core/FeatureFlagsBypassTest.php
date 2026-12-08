<?php

namespace Tests\Feature\Core;

use App\Models\User;
use App\Services\FeatureFlagService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class FeatureFlagsBypassTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_ai_studios_are_disabled_by_default_and_block_direct_url_bypass(): void
    {
        $owner = User::factory()->owner()->withPersonalWorkspace()->create();
        $service = app(FeatureFlagService::class);

        $studios = ['copilot', 'copy', 'visual', 'web', 'motion', 'story', 'campaign'];

        foreach ($studios as $studio) {
            $this->assertFalse($service->isEnabled($studio), "Studio [{$studio}] must default to disabled in WP-01.");

            $this->actingAs($owner)
                ->get(route('studios.show', ['studio' => $studio]))
                ->assertForbidden();

            try {
                $service->assertEnabled($studio);
                $this->fail("Expected FeatureFlagService::assertEnabled('{$studio}') to throw 403.");
            } catch (HttpException $e) {
                $this->assertSame(403, $e->getStatusCode());
            }
        }

        // Unknown studio names also fail closed with 403.
        $this->actingAs($owner)
            ->get(route('studios.show', ['studio' => 'nonexistent']))
            ->assertForbidden();
    }

    public function test_enabling_one_studio_flag_only_unlocks_that_studio(): void
    {
        config()->set('features.studios.copy.enabled', true);

        $user = User::factory()->withPersonalWorkspace()->create();

        $this->actingAs($user)
            ->get(route('studios.show', ['studio' => 'copy']))
            ->assertOk();

        $this->actingAs($user)
            ->get(route('studios.show', ['studio' => 'visual']))
            ->assertForbidden();
    }
}
