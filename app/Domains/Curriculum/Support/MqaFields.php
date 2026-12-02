<?php

namespace App\Domains\Curriculum\Support;

/**
 * The fields of MQA's two-part Programme Accreditation document (S11) that
 * the course record does not already hold, in MQA's published sequence
 * (*Guidelines for Programme Accreditation*, G-39/2022, chapter 2; read in
 * CURRICULUM_PLAN §3a). Each is [heading in the document, the item's label].
 */
final class MqaFields
{
    /** Part A — the institution, typed once per workspace. Grouped as the guideline groups them. */
    public const INSTITUTION = [
        'Capacity and management of the institution' => [
            'introduction' => 'Introduction to the institution',
            'organisation' => 'Organisational structure and management',
            'facilities' => 'Facilities and learning resources',
            'quality_assurance' => 'Internal quality assurance',
        ],
        'Programme coordinator and teaching staff' => [
            'coordinator' => 'Programme coordinator',
            'staff_minimum' => 'Minimum number of teaching staff',
            'staff_qualifications' => 'Minimum qualifications of teaching staff',
            'staff_ratio' => 'Ratio of PhD and Master\'s holders',
            'staff_workload' => 'Workload of teaching staff',
            'staff_appraisal' => 'Appraisal of teaching staff',
            'staff_evaluation' => 'Student evaluation of teaching',
        ],
        'General assessment policies' => [
            'assessment_processes' => 'Assessment processes',
            'proctoring' => 'Proctoring of examinations',
            'progress_reporting' => 'Reporting students\' progress',
            'graduation' => 'Graduation requirements',
            'misconduct' => 'Academic misconduct',
        ],
        'Student withdrawal and refund policies' => [
            'withdrawal' => 'Student withdrawal',
            'refund' => 'Refund of fees',
        ],
    ];

    /** Part B — the programme's own fields beyond the course record. */
    public const PROGRAMME = [
        'entry_language' => 'Language requirements',
        'outcomes' => 'Programme learning outcomes',
        'development' => 'How the programme was developed',
        'medium' => 'Medium of instruction',
        'elearning' => 'E-learning readiness',
    ];

    /** @return list<string> every Part A key, in order */
    public static function institutionKeys(): array
    {
        return array_merge(...array_map('array_keys', array_values(self::INSTITUTION)));
    }
}
