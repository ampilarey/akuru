<?php

namespace App\Domains\Curriculum\Actions\Workspace;

use App\Domains\Curriculum\DTOs\CurriculumScope;
use App\Domains\Curriculum\Models\CurriculumCourse;
use App\Domains\Curriculum\Models\CurriculumInstitution;
use App\Domains\Curriculum\Models\CurriculumWorkspace;
use App\Domains\Curriculum\Support\MqaFields;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * MQA's two-part programme document (S11): Part A, the institution's own
 * sections, typed once per workspace and reused by every programme; Part
 * B's fields the course record does not hold. Shown only while the
 * workspace has the MQA layout on (its Limits page).
 */
class MqaAction
{
    public function on(CurriculumScope $scope): bool
    {
        return (bool) data_get((array) (CurriculumWorkspace::query()->whereKey($scope->workspaceId)->first()?->settings ?? []), 'layouts.mqa', false);
    }

    /** @return array<string, string> Part A, every key present */
    public function institution(CurriculumScope $scope): array
    {
        $saved = (array) (CurriculumInstitution::query()->where('workspace_id', $scope->workspaceId)->first()?->sections ?? []);

        return self::fill(MqaFields::institutionKeys(), $saved);
    }

    /** @param array<string, ?string> $sections */
    public function saveInstitution(CurriculumScope $scope, array $sections): void
    {
        $this->mayEdit($scope);
        $clean = array_map('trim', self::fill(MqaFields::institutionKeys(), $sections));
        CurriculumInstitution::query()->updateOrCreate(['workspace_id' => $scope->workspaceId], ['sections' => $clean, 'updated_by' => $scope->userId]);
    }

    /** @return array<string, string> Part B's own fields for a course, every key present */
    public function programme(CurriculumScope $scope, int $courseId): array
    {
        $saved = (array) (CurriculumCourse::query()->where('workspace_id', $scope->workspaceId)->findOrFail($courseId)->mqa ?? []);

        return self::fill(array_keys(MqaFields::PROGRAMME), $saved);
    }

    /** @param array<string, ?string> $fields */
    public function saveProgramme(CurriculumScope $scope, int $courseId, array $fields): void
    {
        $this->mayEdit($scope);
        $course = CurriculumCourse::query()->where('workspace_id', $scope->workspaceId)->findOrFail($courseId);
        $course->update(['mqa' => array_map('trim', self::fill(array_keys(MqaFields::PROGRAMME), $fields))]);
    }

    /** @return list<string> Part A keys still empty: the screen lists them; the document prints them blank. */
    public function missing(CurriculumScope $scope): array
    {
        return array_keys(array_filter($this->institution($scope), fn ($v) => $v === ''));
    }

    /**
     * @param  list<string>  $keys
     * @return array<string, string>
     */
    private static function fill(array $keys, array $values): array
    {
        $out = [];
        foreach ($keys as $k) {
            $out[$k] = (string) ($values[$k] ?? '');
        }

        return $out;
    }

    private function mayEdit(CurriculumScope $scope): void
    {
        if (! $scope->canEdit()) {
            throw new AuthorizationException(__('curriculum.error_read_only'));
        }
    }
}
