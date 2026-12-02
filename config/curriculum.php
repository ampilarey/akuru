<?php

/*
 * Akuru Curriculum (CURRICULUM_BUILD_SPEC §11): office-wide values. The
 * office changes the assistant's switches and models on its settings page
 * (config/office-knobs.php, product `curriculum`); the key and the chosen
 * provider are typed on the assistant screen, stored encrypted, never here.
 * Everything starts switched off (rule 8).
 */
return [
    // S10: what other institutions pay. Switched off, with no prices: until
    // the office sets both, nothing is charged and nothing is locked. The
    // workspaces the office opens are Akuru's own and never pay.
    'billing' => [
        'enabled' => false,
        'currency' => 'MVR',
        'price_course_year' => 0,
        'allowance_tokens' => 0,
        'topup_price' => 0,
        'topup_tokens' => 0,
        'signup_enabled' => false,
    ],
    'assistant' => [
        'enabled' => (bool) env('CURRICULUM_ASSISTANT_ENABLED', false),
        'features' => [
            'import' => false,
            'draft' => false,
            'improve' => false,
            'check' => false,
            'translate' => false,
            'consistency' => false,
        ],
        'models' => [
            'claude' => env('CURRICULUM_ASSISTANT_CLAUDE_MODEL', 'claude-opus-5-5'),
            'gemini' => env('CURRICULUM_ASSISTANT_GEMINI_MODEL', 'gemini-2.5-pro'),
        ],
        'max_tokens' => 16000,
        // A fixed stand-in for walking the screens on a local site; ignored elsewhere.
        'stand_in' => (bool) env('CURRICULUM_ASSISTANT_STAND_IN', false),
    ],
];
