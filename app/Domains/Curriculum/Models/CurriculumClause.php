<?php

namespace App\Domains\Curriculum\Models;

use Illuminate\Database\Eloquent\Model;

/** Standard text typed once for a course and printed in every subject: late work, academic honesty, the pass rule. */
class CurriculumClause extends Model
{
    protected $fillable = ['workspace_id', 'course_id', 'key', 'text'];
}
