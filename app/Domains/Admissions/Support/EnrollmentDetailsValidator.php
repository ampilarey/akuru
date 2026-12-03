<?php

namespace App\Domains\Admissions\Support;

use Illuminate\Support\Facades\Validator;

/**
 * The learner's details on the enrolment form, as a validator (moved from
 * CourseRegistrationController::validateEnrollRequest, NEXT_WORK_PLAN H6a;
 * the same rules): a new child with an account password, an existing child
 * by id, or an adult enrolling themselves (eighteen or over); whichever ID
 * document was chosen must be filled. The controller turns a failure into
 * the redirect back it always was.
 */
final class EnrollmentDetailsValidator
{
    /** @param  array<string, mixed>  $input */
    public static function make(array $input, string $flow): \Illuminate\Validation\Validator
    {
        $validator = Validator::make($input, self::rules($flow, $input['student_mode'] ?? null));

        // Require whichever ID type was selected.
        $validator->after(function ($v) use ($input) {
            if ($errors = RegistrationPerson::missingIdDocument($input)) {
                foreach ($errors as $field => $message) {
                    $v->errors()->add($field, $message);
                }
            }
        });

        if ($flow === 'adult') {
            $validator->after(function ($validator) use ($input) {
                $dob = $input['dob'] ?? null;
                if ($dob && \Carbon\Carbon::parse($dob)->age < 18) {
                    $validator->errors()->add('dob', __('register.error_adult_self', ['option' => __('register.how_parent')]));
                }
            });
        }

        return $validator;
    }

    /** @return array<string, list<string>> */
    private static function rules(string $flow, mixed $studentMode): array
    {
        if ($flow === 'parent' && $studentMode !== 'new') {
            // `students.id` since Deploy 3 slice 2.
            return ['student_id' => ['required', 'exists:students,id']];
        }
        $rules = RegistrationPerson::NAME_RULES;
        $rules['dob'] = ['required', 'date', 'before:today'];
        $rules['gender'] = ['nullable', 'in:male,female'];
        if ($flow === 'parent') {
            $rules['relationship'] = ['nullable', 'in:father,mother,guardian,other'];
        }
        $rules['id_type'] = ['required', 'in:national_id,passport'];
        $rules['national_id'] = ['nullable', 'string', 'max:20', 'regex:/^[A-Za-z][0-9]{5,9}$/'];
        $rules['passport'] = ['nullable', 'string', 'max:20'];
        if ($flow === 'parent') {
            $rules['child_password'] = ['required', 'string', 'min:8', 'confirmed'];
            $rules['child_password_confirmation'] = ['required', 'string'];
        }

        return $rules;
    }
}
