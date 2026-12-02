<?php

namespace App\Domains\Curriculum\Models;

use Illuminate\Database\Eloquent\Model;

/** An old outline being read into the form (S8). */
class CurriculumImport extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'proposal' => 'array',
        'accepted' => 'array',
        'confirmed_own' => 'boolean',
    ];
}
