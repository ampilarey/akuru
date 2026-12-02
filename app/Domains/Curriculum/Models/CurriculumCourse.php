<?php

namespace App\Domains\Curriculum\Models;

use App\Domains\Curriculum\Enums\CourseStage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** The course record (CURRICULUM_BUILD_SPEC §10): what MQA calls the programme. */
class CurriculumCourse extends Model
{
    protected $fillable = ['workspace_id', 'title', 'short_name', 'faculty', 'department', 'mnqf_level', 'qualification_type', 'study_modes', 'delivery_modes', 'duration', 'start_term', 'leader', 'replaces', 'students_transfer', 'rationale', 'demand', 'entry_general', 'entry_alternative', 'subject_relationships', 'based_on', 'advanced_standing', 'benchmarks', 'support', 'monitoring', 'issues', 'staff', 'part_time_share', 'external', 'consultation', 'confirmations', 'summary_answers', 'mqa', 'stage', 'accredited_on', 'accreditation_ends_on', 'created_by'];

    protected function casts(): array
    {
        return [
            'mnqf_level' => 'integer',
            'study_modes' => 'array',
            'delivery_modes' => 'array',
            'duration' => 'array',
            'leader' => 'array',
            'students_transfer' => 'boolean',
            'demand' => 'array',
            'mqa' => 'array',
            'advanced_standing' => 'array',
            'benchmarks' => 'array',
            'monitoring' => 'array',
            'external' => 'array',
            'consultation' => 'array',
            'confirmations' => 'array',
            'summary_answers' => 'array',
            'stage' => CourseStage::class,
            'accredited_on' => 'date',
            'accreditation_ends_on' => 'date',
        ];
    }

    public function subjects(): HasMany
    {
        return $this->hasMany(CurriculumSubject::class, 'course_id');
    }

    public function objectives(): HasMany
    {
        return $this->hasMany(CurriculumObjective::class, 'course_id');
    }

    public function versions(): HasMany
    {
        return $this->hasMany(CurriculumCourseVersion::class, 'course_id');
    }

    public function clauses(): HasMany
    {
        return $this->hasMany(CurriculumClause::class, 'course_id');
    }
}
