<?php

namespace App\Domains\Admissions\Actions;

use App\Domains\Admissions\Services\Enrollment\EnrollmentResult;
use App\Domains\Admissions\Services\Enrollment\EnrollmentService;

/**
 * The enrolment a finished registration asks for (moved from
 * CourseRegistrationController::processEnrollmentFromSession, NEXT_WORK_PLAN
 * H6a; unchanged): a parent's new child (with the relationship and the
 * child's password), a parent's existing child, or an adult themselves.
 * EnrollmentService makes the pending enrolments and their one payment.
 *
 * @param  array<string, mixed>  $data  the learner details kept in the session
 * @param  list<int>  $courseIds
 */
class EnrollFromRegistrationAction
{
    public function __construct(private EnrollmentService $enrollments) {}

    public function execute(object $user, string $flow, ?string $studentMode, array $data, array $courseIds, mixed $termId, mixed $childPassword): EnrollmentResult
    {
        if ($flow === 'parent') {
            if ($studentMode === 'new') {
                $guardianMeta = ['relationship' => $data['relationship'] ?? 'guardian', 'child_password' => $childPassword];

                return $this->enrollments->enrollByParent($user, $data, $courseIds, $termId, $guardianMeta);
            }

            return $this->enrollments->enrollByParent($user, (int) $data['student_id'], $courseIds, $termId);
        }

        return $this->enrollments->enrollAdultSelf($user, $data, $courseIds, $termId);
    }
}
