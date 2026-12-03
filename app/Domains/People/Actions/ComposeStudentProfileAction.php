<?php

namespace App\Domains\People\Actions;

use App\Domains\Academics\Actions\ListBehaviorRecordsAction;
use App\Domains\People\Enums\ConsentType;
use App\Domains\People\Enums\CustomFieldEntityType;
use App\Domains\People\Models\ParentGuardian;
use App\Domains\People\Models\Student;

/**
 * A student's record as its page draws it: the student, guardians, consents,
 * contacts, behaviour and the form's options (NEXT_WORK_PLAN H6d, moved out
 * of `StudentDirectoryController::show` unchanged).
 */
class ComposeStudentProfileAction
{
    /**
     * @return array<string, mixed>
     */
    public function execute(Student $student, bool $canViewSensitive): array
    {
        $student->load(['guardians', 'emergencyContacts', 'statusHistory']);
        $options = app(ListStudentFormOptionsAction::class)->execute();

        return [
            'student' => $this->student($student, $canViewSensitive),
            'customFields' => app(ListCustomFieldsAction::class)->forProfile(CustomFieldEntityType::Students, (int) $student->id),
            'guardians' => $student->guardians->map(fn (ParentGuardian $guardian) => [
                'id' => $guardian->id,
                'name' => $guardian->full_name,
                'phone' => $guardian->phone,
                'relationship' => $guardian->pivot->relationship,
                'is_primary' => (bool) $guardian->pivot->is_primary,
                'can_pickup' => (bool) $guardian->pivot->can_pickup,
                'financial_responsible' => (bool) $guardian->pivot->financial_responsible,
                // SPEC §9's other four. Serialised through the Action so the
                // labels and the "unknown"/"unverified" fallbacks are decided
                // in one place rather than twice.
                ...app(RecordGuardianLinkPolicyAction::class)->serialize($student, $guardian),
            ]),
            'availableGuardians' => app(ListStudentFormOptionsAction::class)->guardiansNotLinkedTo($student),
            'relationships' => $options['relationships'],
            'statuses' => $options['statuses'],
            'schools' => $options['schools'],
            'classes' => $options['classes'],
            'statusHistory' => app(ListStudentStatusHistoryAction::class)->execute($student),
            'consentTypes' => array_map(fn (ConsentType $type) => $type->value, ConsentType::cases()),
            'consents' => app(ListStudentConsentsAction::class)->execute((int) $student->id),
            // Loaded on this page since August and dropped before serialising:
            // the query ran on every view and the answer reached nobody.
            'emergencyContacts' => app(ListEmergencyContactsAction::class)->execute((int) $student->id),
            'documents' => [],
            'behaviorRecords' => app(ListBehaviorRecordsAction::class)->execute(['student_id' => $student->id]),
            // SPEC §9's consent and verification vocabularies, so the screen
            // never spells the labels for itself.
            'consentStatuses' => $options['consentStatuses'],
            'verificationStatuses' => $options['verificationStatuses'],
            // The Hifz progress tab the retired Blade record used to carry.
            // Still a Blade screen (module data, no React equivalent yet), so
            // it is a plain link, and it is withheld when the §52.27 flag is
            // off rather than sending somebody to a 404.
            'hifzProgressUrl' => config('quran.module_enabled') ? route('students.quran-progress', $student) : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function student(Student $student, bool $canViewSensitive): array
    {
        return [
            'id' => $student->id,
            'student_id' => $student->student_id,
            'first_name' => $student->first_name,
            'middle_name' => $student->middle_name,
            'last_name' => $student->last_name,
            'first_name_dhivehi' => $student->first_name_dhivehi,
            'last_name_dhivehi' => $student->last_name_dhivehi,
            'first_name_arabic' => $student->first_name_arabic,
            'last_name_arabic' => $student->last_name_arabic,
            'date_of_birth' => $student->date_of_birth?->toDateString(),
            'gender' => $student->gender,
            'national_id' => $student->national_id,
            'passport' => $student->passport,
            'email' => $student->email,
            'nationality' => $student->nationality,
            'phone' => $student->phone,
            'address' => $student->address,
            'status' => $student->status?->value,
            'class_id' => $student->class_id,
            'school_id' => $student->school_id,
            'admission_date' => $student->admission_date?->toDateString(),
            'place_of_birth' => $student->place_of_birth,
            'medical' => $canViewSensitive ? [
                'medical_conditions' => $student->medical_conditions,
                'allergies' => $student->allergies,
                'doctor_name' => $student->doctor_name,
                'doctor_phone' => $student->doctor_phone,
            ] : null,
        ];
    }
}
