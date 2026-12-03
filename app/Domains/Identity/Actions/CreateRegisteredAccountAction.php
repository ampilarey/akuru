<?php

namespace App\Domains\Identity\Actions;

use App\Domains\Identity\Models\User;
use App\Domains\Identity\Models\UserContact;

/**
 * The account a new course registration makes once its code is entered
 * (moved out of CourseRegistrationController::verify, NEXT_WORK_PLAN H6a;
 * unchanged): the person, their proven contact as primary and verified, and
 * the email they gave as an unverified contact if it is nobody's yet.
 *
 * @param  array<string, mixed>  $pending  the registration held in the session
 */
class CreateRegisteredAccountAction
{
    public function execute(array $pending): User
    {
        $user = User::create([
            'name' => trim(preg_replace('/\s+/', ' ', $pending['first_name'].' '.($pending['middle_name'] ?? '').' '.$pending['last_name'])),
            'gender' => $pending['gender'],
            'date_of_birth' => $pending['dob'],
            'national_id' => $pending['national_id'],
            'passport' => $pending['passport'],
            'password' => $pending['password_hash'],
            'force_password_change' => false,
        ]);

        UserContact::create([
            'user_id' => $user->id,
            'type' => $pending['contact_type'],
            'value' => $pending['contact_value'],
            'is_primary' => true,
            'verified_at' => now(),
        ]);

        if (! empty($pending['email'])) {
            UserContact::firstOrCreate(
                ['type' => 'email', 'value' => $pending['email']],
                ['user_id' => $user->id, 'is_primary' => false, 'verified_at' => null]
            );
        }

        return $user;
    }
}
