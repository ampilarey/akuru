<?php

namespace App\Domains\Curriculum\Models;

use Illuminate\Database\Eloquent\Model;

/** One subject in a revision round, its assignee, and when it was done (S6). */
class CurriculumRoundSubject extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    protected $casts = ['done_at' => 'datetime'];
}
