<?php

namespace App\Domains\Finance\Actions;

use App\Domains\Finance\Models\Payment;

/**
 * A payment this person already opened for an enrolment in any of these
 * courses and has not finished (moved out of
 * CourseRegistrationController::enroll, NEXT_WORK_PLAN H6a; the same query):
 * its reference, so the registration sends them to it instead of opening a
 * second one.
 */
class FindWaitingEnrollmentPaymentAction
{
    /** @param  list<int>  $courseIds */
    public function execute(int $userId, array $courseIds): ?string
    {
        $payment = Payment::where('user_id', $userId)
            ->whereNotNull('enrollment_pending_payload')
            ->whereIn('status', ['initiated', 'pending'])
            ->get()
            ->first(function ($p) use ($courseIds) {
                $payload = $p->enrollment_pending_payload ?? [];

                return ! empty(array_intersect($payload['course_ids'] ?? [], $courseIds));
            });

        return $payment?->merchant_reference;
    }
}
