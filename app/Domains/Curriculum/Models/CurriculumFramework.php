<?php

namespace App\Domains\Curriculum\Models;

use Illuminate\Database\Eloquent\Model;

/** One version of the reference data the checks read (CURRICULUM_BUILD_SPEC §9). */
class CurriculumFramework extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'data' => 'array',
        'is_current' => 'boolean',
    ];
}
