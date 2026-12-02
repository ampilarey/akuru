<?php

namespace App\Domains\Curriculum\Models;

use App\Domains\Curriculum\Enums\Aided;
use Illuminate\Database\Eloquent\Model;

/** An assessment task of a subject. */
class CurriculumAssessment extends Model
{
    protected $fillable = ['workspace_id', 'subject_id', 'position', 'task', 'type', 'length', 'weight', 'due', 'aided', 'details', 'rubric'];

    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'weight' => 'float',
            'aided' => Aided::class,
            'rubric' => 'array',
        ];
    }
}
