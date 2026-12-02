<?php

namespace App\Domains\Curriculum\Models;

use Illuminate\Database\Eloquent\Model;

/** One of a subject's expected learning outcomes, in order, with the descriptor domains it meets. */
class CurriculumOutcome extends Model
{
    protected $fillable = ['workspace_id', 'subject_id', 'position', 'text', 'domains'];

    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'domains' => 'array',
        ];
    }
}
