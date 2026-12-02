<?php

namespace App\Domains\Curriculum\Models;

use App\Domains\Curriculum\Enums\StructureKind;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Where a subject sits in a version of the course: its semester, core or one of an elective group. */
class CurriculumStructureRow extends Model
{
    public $timestamps = false;

    protected $fillable = ['workspace_id', 'version_id', 'subject_id', 'semester', 'kind', 'elective_group', 'position', 'snapshot', 'change_note'];

    protected function casts(): array
    {
        return [
            'semester' => 'integer',
            'kind' => StructureKind::class,
            'position' => 'integer',
            'snapshot' => 'array',
        ];
    }

    public function version(): BelongsTo
    {
        return $this->belongsTo(CurriculumCourseVersion::class, 'version_id');
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(CurriculumSubject::class, 'subject_id');
    }
}
