<?php

namespace App\Domains\Admissions\Actions;

/**
 * What the registration's details form starts with for a signed-in person
 * (moved from CourseRegistrationController::continueForm, NEXT_WORK_PLAN
 * H6a; unchanged): their own learner profile and children, which of the two
 * ways to enrol to show first, and the fields filled from what is known.
 *
 * @param  object  $user  the signed-in account
 * @return array{existingProfile: mixed, children: \Illuminate\Support\Collection, defaultFlow: string, prefill: array<string, string>}
 */
class BuildRegistrationPrefillAction
{
    public function execute(object $user, ?string $checkoutFlow): array
    {
        $existingProfile = $user->student;
        $children = $user->courseStudents()->orderBy('first_name')->get();

        // Default flow: honour the choice made on checkout start, then fall back to profile.
        $defaultFlow = $checkoutFlow
            ?? ($existingProfile ? 'adult' : ($children->isNotEmpty() ? 'parent' : 'adult'));

        // A name with no profile yet splits Maldivian style: the first word,
        // the last word, and whatever stands between (C17 slice R4).
        $words = preg_split('/\s+/', trim((string) $user->name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $nameParts = [$words[0] ?? '', count($words) > 2 ? implode(' ', array_slice($words, 1, -1)) : '', count($words) > 1 ? end($words) : ''];
        $hasNationalId = ! empty($existingProfile?->national_id ?? $user->national_id);
        $hasPassport = ! empty($existingProfile?->passport);

        return [
            'existingProfile' => $existingProfile,
            'children' => $children,
            'defaultFlow' => $defaultFlow,
            'prefill' => [
                'first_name' => $existingProfile?->first_name ?? $nameParts[0],
                'middle_name' => $existingProfile ? (string) $existingProfile->middle_name : $nameParts[1],
                'last_name' => $existingProfile?->last_name ?? $nameParts[2],
                'dob' => $existingProfile?->dob?->format('Y-m-d') ?? $user->date_of_birth?->format('Y-m-d') ?? '',
                'gender' => $existingProfile?->gender ?? $user->gender ?? '',
                'national_id' => $existingProfile?->national_id ?? $user->national_id ?? '',
                'passport' => $existingProfile?->passport ?? '',
                'id_type' => $hasNationalId ? 'national_id' : ($hasPassport ? 'passport' : 'national_id'),
            ],
        ];
    }
}
