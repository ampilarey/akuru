<?php

namespace App\Domains\Curriculum\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A subject of a course (MQA's module): every field of its outline (spec §5). */
class CurriculumSubject extends Model
{
    protected $fillable = ['workspace_id', 'course_id', 'code', 'name', 'name_alt', 'synopsis', 'credits', 'learning_hours', 'contact_hours', 'delivery_modes', 'lecturer_requirement', 'requisites_note', 'year', 'updated_on', 'vetters', 'mqa', 'created_by'];

    protected function casts(): array
    {
        return [
            'credits' => 'integer',
            'learning_hours' => 'integer',
            'contact_hours' => 'integer',
            'delivery_modes' => 'array',
            'year' => 'integer',
            'updated_on' => 'date',
            'vetters' => 'array',
            'mqa' => 'array',
        ];
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(CurriculumCourse::class, 'course_id');
    }

    public function outcomes(): HasMany
    {
        return $this->hasMany(CurriculumOutcome::class, 'subject_id');
    }

    public function weeks(): HasMany
    {
        return $this->hasMany(CurriculumWeek::class, 'subject_id');
    }

    public function assessments(): HasMany
    {
        return $this->hasMany(CurriculumAssessment::class, 'subject_id');
    }

    public function texts(): HasMany
    {
        return $this->hasMany(CurriculumText::class, 'subject_id');
    }
}
