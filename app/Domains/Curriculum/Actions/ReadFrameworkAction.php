<?php

namespace App\Domains\Curriculum\Actions;

use App\Domains\Curriculum\Models\CurriculumFramework;
use App\Domains\Curriculum\Support\FrameworkDefaults;

/**
 * The current version of the reference data the checks read
 * (CURRICULUM_BUILD_SPEC §9). Office-wide, not a workspace's: every
 * workspace reads the same levels and minimums.
 */
class ReadFrameworkAction
{
    /**
     * @return array{version: int, data: array{levels: array<string, array{entry: string}>, qualifications: array<string, array{level: int, min_credits: int}>, domains: list<string>}}
     */
    public function current(): array
    {
        $row = CurriculumFramework::query()->where('is_current', true)->orderByDesc('version')->first();
        $defaults = FrameworkDefaults::data();
        $data = (array) ($row?->data ?? []);

        return [
            'version' => (int) ($row?->version ?? 0),
            'data' => [
                'levels' => (array) ($data['levels'] ?? $defaults['levels']),
                'qualifications' => (array) ($data['qualifications'] ?? $defaults['qualifications']),
                'domains' => array_values((array) ($data['domains'] ?? $defaults['domains'])),
            ],
        ];
    }
}
