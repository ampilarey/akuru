<?php

namespace App\Domains\Curriculum\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A version of a course's structure; Annex 1 sets two side by side (S6). */
class CurriculumCourseVersion extends Model
{
    protected $fillable = ['workspace_id', 'course_id', 'number', 'label', 'note', 'is_current', 'created_by'];

    protected function casts(): array
    {
        return [
            'number' => 'integer',
            'is_current' => 'boolean',
        ];
    }

    public function rows(): HasMany
    {
        return $this->hasMany(CurriculumStructureRow::class, 'version_id');
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(CurriculumCourse::class, 'course_id');
    }
}
