<?php

namespace App\Domains\Curriculum\Support;

/**
 * The fields of MQA's two-part Programme Accreditation document (D6) that
 * the course record does not already hold, with the numbers and titles of
 * *Guidelines for Programme Accreditation* (Guideline No. 2022/G-39,
 * chapter 2), read from mqa.gov.mv on 2026-12-03. Applicants are asked to
 * follow its sequence, so the document prints these numbers.
 */
final class MqaFields
{
    /** Part A — the institution, typed once per workspace: group title => key => [number, title]. */
    public const INSTITUTION = [
        '1. Institutional Capacity and Management' => [
            'introduction' => ['1.1', 'Introduction of the HEI'],
            'organisation' => ['1.2', 'Organization'],
            'facilities' => ['1.3', 'Relevant facilities and resources'],
            'quality_assurance' => ['1.4', 'Brief explanation of the internal quality assurance mechanism'],
        ],
        '2. Instruction and Academic Staffing' => [
            'coordinator' => ['2.1.1', 'Minimum academic qualifications and teaching experience of the Programme Co-ordinator'],
            'coordinator_duties' => ['2.1.2', 'Responsibilities of the Programme Co-ordinator'],
            'staff_minimum' => ['2.2.1', 'Minimum number of teaching staff required for this Programme'],
            'staff_qualifications' => ['2.2.2', 'Minimum academic qualifications and teaching experience of the teaching staff'],
            'staff_ratio' => ['2.2.2', 'Proportion of teaching staff holding a PhD or a Master\'s degree'],
            'staff_workload' => ['2.2.3', 'Responsibilities of the teaching staff, and their workload'],
            'staff_appraisal' => ['2.3.1', 'Performance criteria and process to be utilized for staff appraisal'],
            'staff_evaluation' => ['2.3.2', 'Arrangements in place for students\' evaluation of the Programme'],
        ],
        '3. General Student Assessment Policies and Procedures' => [
            'assessment_processes' => ['3.1', 'Assessment and evaluation processes'],
            'proctoring' => ['3.2', 'Proctoring mechanism – if the delivery modality is e-learning or blended'],
            'progress_reporting' => ['3.3', 'Procedure on reporting students\' academic progress'],
            'graduation' => ['3.4', 'Graduation requirements'],
            'misconduct' => ['3.5', 'Policy on academic misconduct'],
        ],
        '4. Student Withdrawal' => [
            'dismissal' => ['4.1', 'Policy on the dismissal of a student and tuition fee reimbursement'],
            'withdrawal' => ['4.2', 'Policy on voluntary withdrawal and tuition fee reimbursement'],
            'compensation' => ['4.3', 'Policy on compensation for students and alternative arrangements'],
        ],
    ];

    /** Part B — the programme's own fields beyond the course record: key => [number, title]. */
    public const PROGRAMME = [
        'entry_language' => ['5.3', 'Language requirement'],
        'standing_verification' => ['6.2', 'Methods of verifying the validity of prior learning to grant advanced standing'],
        'standing_max_credits' => ['6.3', 'Maximum credits to be granted as advanced standing'],
        'outcomes' => ['7.2', 'Outcomes of the programme'],
        'development' => ['7.3', 'Method/ process utilized in programme development'],
        'medium' => ['7.6', 'Medium of instruction'],
        'elearning' => ['8.1', 'Technical readiness for e-learning'],
        'elearning_quality' => ['8.2', 'Institutional internal e-learning quality assurance policies'],
        'elearning_proof' => ['8.3', 'Proof of readiness to deliver an e-learning programme'],
        'outcomes_overlap' => ['9', 'Any overlap between learning outcomes'],
    ];

    /** @return list<string> every Part A key, in order */
    public static function institutionKeys(): array
    {
        return array_merge(...array_map('array_keys', array_values(self::INSTITUTION)));
    }

    /** "7.3 Method/ process utilized in programme development" */
    public static function programmeLabel(string $key): string
    {
        return self::PROGRAMME[$key][0].' '.self::PROGRAMME[$key][1];
    }
}
