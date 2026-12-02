<?php

namespace App\Domains\Curriculum\Models;

use Illuminate\Database\Eloquent\Model;

/** A document made from a curriculum record, kept on the private disk (S4). */
class CurriculumDocument extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'checks_snapshot' => 'array',
    ];
}
