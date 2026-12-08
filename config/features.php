<?php

/**
 * Config-based feature flags gating AI studios and Copilot until each roadmap gate is accepted (T07).
 *
 * All AI studios MUST remain disabled (false) by default in WP-01.
 * Backend middleware (`EnsureFeatureEnabled`) and `FeatureFlagService` enforce these flags server-side.
 */

return [
    'studios' => [
        'copilot' => [
            'enabled' => (bool) env('FEATURE_COPILOT', false),
            'name' => 'NK Copilot',
            'summary' => 'Natural creative chat, editable memory and controlled studio actions.',
            'target_wp' => 'WP-03',
        ],
        'copy' => [
            'enabled' => (bool) env('FEATURE_COPY', false),
            'name' => 'NK Copy',
            'summary' => 'Marketing strategy, sales copy, scripts and multilingual rewrites.',
            'target_wp' => 'WP-03',
        ],
        'visual' => [
            'enabled' => (bool) env('FEATURE_VISUAL', false),
            'name' => 'NK Visual',
            'summary' => 'Posters, product visuals, thumbnails and reference-guided refinement.',
            'target_wp' => 'WP-04',
        ],
        'web' => [
            'enabled' => (bool) env('FEATURE_WEB', false),
            'name' => 'NK Web',
            'summary' => 'Responsive frontend landing pages with isolated preview and ZIP export.',
            'target_wp' => 'WP-05',
        ],
        'motion' => [
            'enabled' => (bool) env('FEATURE_MOTION', false),
            'name' => 'NK Motion',
            'summary' => 'Text and image-to-video generation with async reconciliation.',
            'target_wp' => 'WP-06',
        ],
        'story' => [
            'enabled' => (bool) env('FEATURE_STORY', false),
            'name' => 'NK Story',
            'summary' => 'Ordered scene storyboards, keyframes and animation workflows.',
            'target_wp' => 'WP-07',
        ],
        'campaign' => [
            'enabled' => (bool) env('FEATURE_CAMPAIGN', false),
            'name' => 'NK Campaign',
            'summary' => 'Budget-approved multi-studio campaign planning and production.',
            'target_wp' => 'WP-08',
        ],
    ],
];
