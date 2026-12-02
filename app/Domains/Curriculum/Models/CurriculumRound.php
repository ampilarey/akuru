<?php

namespace App\Domains\Curriculum\Models;

use Illuminate\Database\Eloquent\Model;

/** A revision round: subjects assigned to members, due on a date (S6). */
class CurriculumRound extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['due_on' => 'date'];
}
