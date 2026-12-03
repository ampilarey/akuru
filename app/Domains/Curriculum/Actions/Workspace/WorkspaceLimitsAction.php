<?php

namespace App\Domains\Curriculum\Actions\Workspace;

use App\Domains\Curriculum\DTOs\CurriculumScope;
use App\Domains\Curriculum\Models\CurriculumWorkspace;
use App\Domains\Curriculum\Support\WorkspaceLimits;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * A workspace's limits (the ⚙ of CURRICULUM_BUILD_SPEC §9) and whether its
 * subjects show the MQA fields. Every member reads them; the owner sets them.
 */
class WorkspaceLimitsAction
{
    /** @return array{limits: array<string, int|bool>, defaults: array<string, int|bool>, ranges: array<string, array{0: int, 1: int}>, mqa: bool} */
    public function present(CurriculumScope $scope): array
    {
        $settings = $this->settings($scope);

        return [
            'limits' => WorkspaceLimits::from($settings),
            'defaults' => WorkspaceLimits::DEFAULTS,
            'ranges' => WorkspaceLimits::RANGES,
            'mqa' => (bool) data_get($settings, 'layouts.mqa', false),
        ];
    }

    /** @param array<string, mixed> $data */
    public function save(CurriculumScope $scope, array $data): void
    {
        if (! $scope->canManageMembers()) {
            throw new AuthorizationException(__('curriculum.error_owner_only'));
        }
        $workspace = CurriculumWorkspace::query()->whereKey($scope->workspaceId)->firstOrFail();
        $current = WorkspaceLimits::from((array) ($workspace->settings ?? []));
        $limits = [];
        foreach (WorkspaceLimits::DEFAULTS as $key => $default) {
            $limits[$key] = is_bool($default) ? (bool) ($data[$key] ?? false) : (int) ($data[$key] ?? $current[$key]);
        }
        // A floor above its ceiling would fail every subject: keep them in order.
        $limits['outcomes_max'] = max($limits['outcomes_max'], $limits['outcomes_min']);
        $limits['core_texts_max'] = max($limits['core_texts_max'], $limits['core_texts_min']);
        $settings = (array) ($workspace->settings ?? []);
        unset($settings['weeks']);
        $settings['limits'] = $limits;
        $settings['layouts'] = array_merge((array) ($settings['layouts'] ?? []), ['mqa' => (bool) ($data['mqa'] ?? false)]);
        $workspace->update(['settings' => $settings]);
    }

    /** @return array<string, mixed> */
    private function settings(CurriculumScope $scope): array
    {
        return (array) (CurriculumWorkspace::query()->whereKey($scope->workspaceId)->first()?->settings ?? []);
    }
}
