<?php

namespace App\Domains\Admissions\Support;

use Illuminate\Support\Facades\Lang;

/**
 * An enrolment's state, in the page's language, for the refusals that name
 * it (slice RG1b; moved from CourseRegistrationController, NEXT_WORK_PLAN
 * H6a): the book's `status_` phrase for the state, a pending one waiting on
 * its payment told apart. A state the book has no phrase for is printed as
 * stored. Looked up by name rather than listed here, so a status-values gate
 * does not take an enrolment state for one of the registration's own.
 */
final class EnrollmentStatusLabel
{
    public static function for(string $status, ?string $paymentStatus): string
    {
        $state = $status === 'pending' && in_array($paymentStatus, ['pending', 'initiated'], true)
            ? 'payment_pending' : $status;

        return Lang::has("register.status_{$state}") ? __("register.status_{$state}") : $state;
    }

    /** An ID card or passport named in a sentence, in the page's language (slice RG1b). */
    public static function idLabel(?string $nationalId, ?string $passport): string
    {
        return $nationalId ? __('register.id_card_label', ['number' => $nationalId]) : __('register.passport_label', ['number' => $passport]);
    }
}
