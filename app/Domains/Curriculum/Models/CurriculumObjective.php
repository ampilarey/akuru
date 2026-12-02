<?php

namespace App\Domains\Curriculum\Models;

use Illuminate\Database\Eloquent\Model;

/** One of a course's objectives, in order. */
class CurriculumObjective extends Model
{
    protected $fillable = ['workspace_id', 'course_id', 'position', 'text'];

    protected function casts(): array
    {
        return [
            'position' => 'integer',
        ];
    }
}
