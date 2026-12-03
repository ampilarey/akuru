<?php

namespace App\Domains\Academics\Actions;

use App\Domains\Academics\Enums\AttendanceMode;
use App\Domains\Academics\Enums\AttendanceStatus;
use App\Domains\Academics\Models\LessonLog;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * One register as its page draws it: the lesson, the plan's topics, homework,
 * materials and — when attendance is taken per lesson — the roster and the
 * marks already made (NEXT_WORK_PLAN H6c, moved out of
 * `TeacherRegisterController::show` unchanged).
 */
class ComposeRegisterPageAction
{
    /**
     * @return array<string, mixed>
     */
    public function execute(LessonLog $lessonLog, bool $canSubmit): array
    {
        $settings = app(ResolveAttendanceSettingsAction::class)->execute();
        $perLesson = $settings['mode'] === AttendanceMode::PerLesson;
        $attached = $this->materialIds($lessonLog->teachingMaterials());
        $sentHome = $this->materialIds($lessonLog->homeworkMaterials());

        return [
            'register' => app(ListTeacherTodayRegistersAction::class)->serialize(collect([$lessonLog]))->first(),
            'topics' => app(ListPlanTopicsForRegisterAction::class)->execute($lessonLog),
            'homework' => $lessonLog->homework,
            'homeworkDueDate' => $lessonLog->homework_due_date?->toDateString(),
            // The next time this class actually meets this subject. Defaulting
            // to tomorrow sets homework due on days with no lesson, which is
            // how work goes unhanded-in and nobody knows why.
            'nextLessonDate' => app(ResolveNextLessonDateForClassAction::class)->execute(
                (int) $lessonLog->classroom_id,
                $lessonLog->subject_id ? (int) $lessonLog->subject_id : null,
                $lessonLog->date?->toDateString() ?? now()->toDateString(),
            ),
            // The legacy free-text column, still shown (rule 9) …
            'materials' => is_array($lessonLog->materials) ? implode(', ', $lessonLog->materials) : '',
            // … alongside the structured library (E13a). The picker syncs, so
            // it must show everything already attached — narrowing it by
            // subject alone would silently unattach on the next save.
            'attachedMaterials' => $attached,
            // Which of them the family sees on the homework (E13b).
            'homeworkMaterials' => $sentHome,
            'materialLibrary' => app(ListTeachingMaterialsAction::class)->execute([
                'subject_id' => $lessonLog->subject_id,
                'include_general' => true,
                'include_ids' => $attached,
            ]),
            'notes' => $lessonLog->notes,
            'canSubmit' => $canSubmit,
            'attendanceMode' => $settings['mode']->value,
            'attendanceStatuses' => array_map(fn (AttendanceStatus $status) => $status->value, AttendanceStatus::teacherSettable()),
            'roster' => $perLesson ? app(ListClassRosterAction::class)->execute((int) $lessonLog->classroom_id) : collect(),
            'marks' => $perLesson ? $this->marks($lessonLog) : collect(),
        ];
    }

    /** The marks already made for this lesson's period. */
    private function marks(LessonLog $lessonLog): mixed
    {
        return app(ListClassAttendanceAction::class)->execute([
            'class_id' => $lessonLog->classroom_id,
            'from' => $lessonLog->date?->toDateString(),
            'to' => $lessonLog->date?->toDateString(),
        ])->where('period_id', $lessonLog->period_id)->values();
    }

    /** @return list<int> */
    private function materialIds(BelongsToMany $materials): array
    {
        return $materials->pluck('teaching_materials.id')->map(fn ($id): int => (int) $id)->all();
    }
}
