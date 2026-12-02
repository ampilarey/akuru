<?php

namespace App\Domains\Curriculum\Models;

use Illuminate\Database\Eloquent\Model;

/** One call to the writing assistant, queued, then done or failed (S7). */
class CurriculumAssistantRun extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'ok' => 'boolean',
        'result' => 'array',
        'context' => 'array',
    ];
}
