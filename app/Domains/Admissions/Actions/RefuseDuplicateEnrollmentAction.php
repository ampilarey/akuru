<?php

namespace App\Domains\Admissions\Actions;

use App\Domains\Admissions\Support\EnrollmentStatusLabel;
use App\Domains\Courses\Actions\FindLiveEnrollmentAction;
use App\Domains\People\Actions\RegisterCourseStudentAction;
use App\Support\PersonName;

/**
 * Why a course registration may not enrol this learner again, keyed by the
 * field it is about, or null (moved from CourseRegistrationController's
 * `enroll` and `selfEnrolmentRefusal`, NEXT_WORK_PLAN H6a; the same checks
 * and the same sentences). Every check happens before a code is sent.
 */
class RefuseDuplicateEnrollmentAction
{
    public function __construct(private FindLiveEnrollmentAction $enrollments, private RegisterCourseStudentAction $students) {}

    /**
     * The enrolment form: an adult already enrolled, a parent's existing
     * child already enrolled, or a parent's "new" child whose ID card or
     * passport is a learner the system knows.
     *
     * @param  array<string, mixed>  $data  the validated learner details
     * @param  list<int>  $courseIds
     * @return array<string, string>|null
     */
    public function forEnrollment(int $userId, ?int $ownStudentId, string $flow, ?string $studentMode, array $data, array $courseIds): ?array
    {
        if ($flow === 'adult' && $ownStudentId) {
            $existing = $this->enrollments->execute($ownStudentId, $courseIds);
            if ($existing) {
                $title = $existing['course_title'] ?? $this->enrollments->firstTitleAmong($courseIds) ?? __('register.this_course');

                return ['course_ids' => __('register.error_already_enrolled', ['course' => $title, 'status' => $this->status($existing)])];
            }
        }

        if ($flow === 'parent' && $studentMode === 'existing' && ! empty($data['student_id'])) {
            $studentId = (int) $data['student_id'];
            $existing = $this->enrollments->execute($studentId, $courseIds);
            if ($existing) {
                $title = $existing['course_title'] ?? $this->enrollments->titleOf($courseIds[0]) ?? __('register.this_course');
                $known = $this->students->forActor($userId, $studentId);
                $studentName = $known !== null ? PersonName::ofStudent($known) : __('register.this_learner');

                return ['student_id' => __('register.error_child_enrolled', ['name' => $studentName, 'course' => $title, 'status' => $this->status($existing)])];
            }
        }

        if ($flow === 'parent' && $studentMode === 'new') {
            $searchNid = ($data['id_type'] ?? '') === 'national_id' ? strtoupper(trim($data['national_id'] ?? '')) : null;
            $searchPassport = ($data['id_type'] ?? '') === 'passport' ? strtoupper(trim($data['passport'] ?? '')) : null;
            $existingStudent = $this->students->findChildByIdentity($userId, $searchNid, $searchPassport)
                ?? $this->students->findWithAccountByIdentity($searchNid, $searchPassport);
            if ($existingStudent) {
                $existing = $this->enrollments->execute((int) $existingStudent['id'], $courseIds);
                // The ID belongs to a known student — always report the real name.
                $realName = PersonName::ofStudent($existingStudent);
                $idLabel = EnrollmentStatusLabel::idLabel($searchNid, $searchPassport);
                if ($existing) {
                    $title = $existing['course_title'] ?? $this->enrollments->titleOf($courseIds[0]) ?? __('register.this_course');

                    return ['national_id' => __('register.error_id_enrolled', ['id' => $idLabel, 'name' => $realName, 'course' => $title, 'status' => $this->status($existing)])];
                }

                // ID exists but not yet enrolled in this course — warn the parent, naming the choice as the form does (slice RG1b).
                return ['national_id' => __('register.error_id_your_child', ['id' => $idLabel, 'name' => $realName, 'option' => __('register.child_existing')])];
            }
        }

        return null;
    }

    /**
     * The password page, before an adult enrols themselves (slice RG1b):
     * under eighteen, or an ID card or passport that is already another
     * learner's.
     *
     * @param  array<string, mixed>  $input
     * @param  list<int>  $courseIds
     * @return array<string, string>|null
     */
    public function forSelfEnrolment(array $input, array $courseIds): ?array
    {
        if (\Carbon\Carbon::parse($input['dob'] ?? null)->age < 18) {
            return ['dob' => __('register.error_adult_password')];
        }

        $searchNid = ($input['id_type'] ?? null) === 'national_id' ? strtoupper(trim($input['national_id'] ?? '')) : null;
        $searchPassport = ($input['id_type'] ?? null) === 'passport' ? strtoupper(trim($input['passport'] ?? '')) : null;
        $candidate = $this->students->findWithAccountByIdentity($searchNid, $searchPassport);
        if ($candidate === null) {
            return null;
        }

        $field = $searchNid ? 'national_id' : 'passport';
        $idLabel = EnrollmentStatusLabel::idLabel($searchNid, $searchPassport);
        $realName = PersonName::ofStudent($candidate);
        $existing = $this->enrollments->execute((int) $candidate['id'], $courseIds);
        if ($existing) {
            $title = $existing['course_title'] ?? $this->enrollments->firstTitleAmong($courseIds) ?? __('register.this_course');

            return [$field => __('register.error_id_enrolled', ['id' => $idLabel, 'name' => $realName, 'course' => $title, 'status' => $this->status($existing)])];
        }

        return [$field => __('register.error_id_log_in', ['id' => $idLabel, 'name' => $realName])];
    }

    /** @param  array{status: string, payment_status: ?string}  $enrollment */
    private function status(array $enrollment): string
    {
        return EnrollmentStatusLabel::for($enrollment['status'], $enrollment['payment_status']);
    }
}
