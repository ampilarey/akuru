<?php

namespace App\Domains\Admissions\Support;

/**
 * The person a course registration is about, as its forms ask for them
 * (moved from CourseRegistrationController's `start` and `setPassword`,
 * NEXT_WORK_PLAN H6a; the same rules and the same shaping).
 */
final class RegistrationPerson
{
    public const NAME_RULES = [
        'first_name' => ['required', 'string', 'max:100'],
        'middle_name' => ['nullable', 'string', 'max:150'],
        'last_name' => ['required', 'string', 'max:100'],
    ];

    /** The new account's details and password, on the first page and on the password page. */
    public const ACCOUNT_RULES = [
        ...self::NAME_RULES,
        'gender' => ['required', 'in:male,female'],
        'dob' => ['required', 'date', 'before:today'],
        'id_type' => ['required', 'in:national_id,passport'],
        'national_id' => ['nullable', 'string', 'max:20'],
        'passport' => ['nullable', 'string', 'max:20'],
        'email' => ['nullable', 'email', 'max:255'],
        'password' => ['required', 'string', 'min:8', 'confirmed'],
    ];

    /**
     * The ID document the person chose, left empty: the field and its message, or null.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, string>|null
     */
    public static function missingIdDocument(array $input): ?array
    {
        if (($input['id_type'] ?? null) === 'national_id' && empty(trim((string) ($input['national_id'] ?? '')))) {
            return ['national_id' => __('register.error_id_card')];
        }
        if (($input['id_type'] ?? null) === 'passport' && empty(trim((string) ($input['passport'] ?? '')))) {
            return ['passport' => __('register.error_passport')];
        }

        return null;
    }

    /**
     * The student's details for an adult's own enrolment, from the password page.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public static function studentData(array $input): array
    {
        return [
            'first_name' => trim($input['first_name']),
            'middle_name' => trim((string) ($input['middle_name'] ?? null)),
            'last_name' => trim($input['last_name']),
            'dob' => $input['dob'],
            'gender' => $input['gender'],
            'id_type' => $input['id_type'],
            'national_id' => $input['id_type'] === 'national_id' ? strtoupper(trim($input['national_id'])) : null,
            'passport' => $input['id_type'] === 'passport' ? strtoupper(trim($input['passport'])) : null,
        ];
    }

    /**
     * The registration held in the session until its code is entered: no account exists yet.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public static function pending(array $input, string $contactType, string $contactValue, ?string $email, string $flowType, string $passwordHash): array
    {
        return [
            'contact_type' => $contactType,
            'contact_value' => $contactValue,
            'first_name' => trim($input['first_name']),
            'middle_name' => trim((string) ($input['middle_name'] ?? null)),
            'last_name' => trim($input['last_name']),
            'gender' => $input['gender'],
            'dob' => $input['dob'],
            'id_type' => $input['id_type'],
            'national_id' => $input['id_type'] === 'national_id' ? strtoupper(trim($input['national_id'] ?? '')) : null,
            'passport' => $input['id_type'] === 'passport' ? strtoupper(trim($input['passport'] ?? '')) : null,
            'email' => $email,
            'password_hash' => $passwordHash,
            'flow_type' => $flowType,
        ];
    }
}
