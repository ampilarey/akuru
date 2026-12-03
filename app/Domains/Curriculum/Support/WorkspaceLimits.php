<?php

namespace App\Domains\Curriculum\Support;

/**
 * The limits marked ⚙ in CURRICULUM_BUILD_SPEC §9, kept on the workspace's
 * settings under `limits`. A workspace that has set none uses these.
 */
final class WorkspaceLimits
{
    /** @var array<string, int|bool> */
    public const DEFAULTS = [
        'weeks' => 15,
        'outcomes_min' => 4,
        'outcomes_max' => 8,
        'subtopics_max' => 8,
        'objectives_max' => 6,
        'last_week_review' => true,
        'core_texts_min' => 2,
        'core_texts_max' => 3,
        'supplementary_max' => 4,
        'dhivehi_text' => false,
        'text_age_years' => 5,
        // NEXT_WORK_PLAN C5: made documents older than this are removed (the newest of each kind stays); 0 keeps them all.
        'keep_documents_days' => 0,
    ];

    /** @var array<string, array{0: int, 1: int}> the range each number may take */
    public const RANGES = [
        'weeks' => [1, 30],
        'outcomes_min' => [1, 20],
        'outcomes_max' => [1, 20],
        'subtopics_max' => [1, 40],
        'objectives_max' => [1, 40],
        'core_texts_min' => [0, 10],
        'core_texts_max' => [0, 10],
        'supplementary_max' => [0, 20],
        'text_age_years' => [1, 50],
        'keep_documents_days' => [0, 3650],
    ];

    /**
     * @param  array<string, mixed>  $settings  the workspace's settings
     * @return array<string, int|bool>
     */
    public static function from(array $settings): array
    {
        $saved = (array) ($settings['limits'] ?? []);
        // S2 kept the number of weeks at the top of the settings.
        if (! isset($saved['weeks']) && isset($settings['weeks'])) {
            $saved['weeks'] = $settings['weeks'];
        }
        $limits = [];
        foreach (self::DEFAULTS as $key => $default) {
            $value = $saved[$key] ?? $default;
            $limits[$key] = is_bool($default) ? (bool) $value : (int) $value;
        }

        return $limits;
    }
}
