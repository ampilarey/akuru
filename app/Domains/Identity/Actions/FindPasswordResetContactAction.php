<?php

namespace App\Domains\Identity\Actions;

use App\Domains\Identity\Models\User;
use App\Domains\Identity\Models\UserContact;

/**
 * Where a password-reset code goes (NEXT_WORK_PLAN H6d, moved out of
 * `PasswordOtpController::sendOtp` unchanged).
 */
class FindPasswordResetContactAction
{
    /**
     * The account a national ID number names, if any.
     *
     * The passport lookup that used to sit beside this queried
     * `users.passport`, and **that column does not exist** — passport lives
     * on `students`, `registration_students` and `staff_profiles`. Because
     * PHP only evaluates the right-hand side of `??` when the left is null,
     * every identifier that was *not* a matching national ID reached it and
     * returned a 500 from a public, unauthenticated endpoint. A wrong guess
     * crashed "forgot password".
     *
     * It is removed rather than repointed: on those three tables `passport`
     * is cast `encrypted`, so `LOWER(passport) = ?` could never match a value
     * anyway. Making passport reset actually work needs a blind index or a
     * decrypt-and-scan, which is a design decision rather than a repair.
     */
    public function userByNationalId(string $identifier): ?User
    {
        return User::whereRaw('LOWER(national_id) = ?', [strtolower($identifier)])->first();
    }

    /**
     * For a student, a guardian's verified mobile; otherwise, or when the
     * guardian has none, the account's own verified contact, primary first.
     */
    public function forUser(User $targetUser): ?UserContact
    {
        $studentProfile = $targetUser->student;
        $resetContact = null;

        if ($studentProfile) {
            $guardianUser = $studentProfile->guardians()->first()?->user;
            if ($guardianUser) {
                $resetContact = $guardianUser->contacts()
                    ->where('type', 'mobile')
                    ->whereNotNull('verified_at')
                    ->first();
            }
        }

        // Fall back to child's own contacts if no guardian contact found
        if (! $resetContact) {
            $resetContact = $targetUser->contacts()
                ->whereNotNull('verified_at')
                ->orderByDesc('is_primary')
                ->first();
        }

        return $resetContact;
    }
}
