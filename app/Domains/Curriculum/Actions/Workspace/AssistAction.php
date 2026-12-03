<?php

namespace App\Domains\Curriculum\Actions\Workspace;

use App\Domains\Curriculum\Actions\ReadFrameworkAction;
use App\Domains\Curriculum\DTOs\CurriculumScope;
use App\Domains\Curriculum\Models\CurriculumAssistantRun;
use App\Domains\Curriculum\Models\CurriculumCourse;
use App\Domains\Curriculum\Models\CurriculumOutcome;
use App\Domains\Curriculum\Support\AssistPrompts;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

/**
 * The writing help (CURRICULUM_BUILD_SPEC §12 S9). Asking queues a call
 * through the assistant's one door and returns its run; the answer is a
 * suggestion on the screen. Only `accept` changes the record — with the
 * value the person accepted, as they corrected it, never the raw answer.
 */
class AssistAction
{
    public function askSubject(CurriculumScope $scope, int $subjectId, string $feature, ?string $field): int
    {
        $record = app(SubjectRecordsAction::class)->present($scope, $subjectId);
        if ($feature === 'draft' && $field === 'outcomes' && $record['outcomes'] !== []) {
            throw ValidationException::withMessages(['field' => __('curriculum.assist_draft_outcomes_exist')]);
        }
        if (! in_array($feature, ['draft', 'improve', 'check', 'translate'], true)) {
            throw ValidationException::withMessages(['feature' => __('curriculum.assistant_off')]);
        }
        $request = AssistPrompts::subject($feature, $field, $record, $this->level($scope, (int) $record['course']['id']));

        return app(AssistantAction::class)->ask($scope, $request, ['subject_id' => $subjectId, 'field' => $field]);
    }

    public function askCourse(CurriculumScope $scope, int $courseId): int
    {
        $course = app(CourseRecordsAction::class)->present($scope, $courseId);
        $subjects = array_map(fn ($s) => app(SubjectRecordsAction::class)->present($scope, $s['id']), $course['subjects']);

        return app(AssistantAction::class)->ask($scope, AssistPrompts::consistency(['title' => $course['course']['title'], 'objectives' => $course['objectives']], $subjects), ['course_id' => $courseId]);
    }

    /**
     * Put an accepted draft or improvement into the subject.
     *
     * @param  string|list<string>  $value  the suggestion as the person accepted it
     */
    public function accept(CurriculumScope $scope, int $runId, string|array $value): int
    {
        if (! $scope->canEdit()) {
            throw new AuthorizationException(__('curriculum.error_read_only'));
        }
        $run = CurriculumAssistantRun::query()->where('workspace_id', $scope->workspaceId)->findOrFail($runId);
        $subjectId = (int) data_get($run->context, 'subject_id');
        $field = (string) data_get($run->context, 'field');
        if ($run->status !== 'done' || ! in_array($run->feature, ['draft', 'improve'], true) || $subjectId === 0 || ! array_key_exists($field, AssistPrompts::FIELDS)) {
            throw ValidationException::withMessages(['run' => __('curriculum.assist_nothing_to_accept')]);
        }
        $records = app(SubjectRecordsAction::class);
        // An emptied suggestion is not an acceptance: it would wipe the field, or every outcome with what covers it.
        $texts = array_values(array_filter(array_map(fn ($t) => trim((string) $t), (array) $value), fn ($t) => $t !== ''));
        if ($texts === []) {
            throw ValidationException::withMessages(['run' => __('curriculum.assist_nothing_to_accept')]);
        }
        if (AssistPrompts::FIELDS[$field] === 'text') {
            $records->update($scope, $subjectId, [$field => trim((string) (is_array($value) ? $texts[0] : $value))]);
        } else {
            $existing = CurriculumOutcome::query()->where('workspace_id', $scope->workspaceId)->where('subject_id', $subjectId)->orderBy('position')->orderBy('id')->get();
            // An improvement keeps each outcome's id and domains, so what covers it survives.
            $items = array_map(fn ($text, $i) => isset($existing[$i]) ? ['id' => $existing[$i]->id, 'text' => $text, 'domains' => array_values((array) ($existing[$i]->domains ?? []))] : ['text' => $text, 'domains' => []], $texts, array_keys($texts));
            $records->saveOutcomes($scope, $subjectId, $items);
        }
        $run->update(['context' => (array) $run->context + ['accepted' => true]]);

        return $subjectId;
    }

    private function level(CurriculumScope $scope, int $courseId): ?int
    {
        $course = CurriculumCourse::query()->where('workspace_id', $scope->workspaceId)->findOrFail($courseId);
        if ($course->mnqf_level !== null) {
            return (int) $course->mnqf_level;
        }
        $q = app(ReadFrameworkAction::class)->current()['data']['qualifications'][$course->qualification_type ?? ''] ?? null;

        return $q === null ? null : (int) $q['level'];
    }
}
