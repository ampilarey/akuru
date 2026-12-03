<?php

namespace App\Domains\Courses\Actions;

use App\Domains\Courses\Models\Course;
use App\Domains\Courses\Models\CourseEnrollment;

/**
 * What the course registration needs to refuse a second enrolment (moved
 * out of CourseRegistrationController::enroll, NEXT_WORK_PLAN H6a; the same
 * queries): a student's enrolment in any of these courses that was not
 * rejected, and course titles to name in the refusal.
 */
class FindLiveEnrollmentAction
{
    /**
     * @param  list<int>  $courseIds
     * @return array{status: string, payment_status: ?string, course_title: ?string}|null
     */
    public function execute(int $studentId, array $courseIds): ?array
    {
        $existing = CourseEnrollment::where('unified_student_id', $studentId)
            ->whereIn('course_id', $courseIds)
            ->where('status', '!=', 'rejected')
            ->with('course')
            ->first();

        return $existing === null ? null : [
            'status' => (string) $existing->status,
            'payment_status' => $existing->payment_status,
            'course_title' => $existing->course?->title,
        ];
    }

    /** @param  list<int>  $courseIds  the title of the first of these courses the database returns */
    public function firstTitleAmong(array $courseIds): ?string
    {
        return Course::whereIn('id', $courseIds)->first()?->title;
    }

    public function titleOf(mixed $courseId): ?string
    {
        return Course::find($courseId)?->title;
    }

    /**
     * @param  list<int>  $courseIds
     * @return string|null the title of the first of these courses whose enrolment is closed
     */
    public function firstClosedTitle(array $courseIds): ?string
    {
        return Course::query()->whereIn('id', $courseIds)->get()->first(fn (Course $course) => ! $course->is_enrollment_open)?->title;
    }
}
