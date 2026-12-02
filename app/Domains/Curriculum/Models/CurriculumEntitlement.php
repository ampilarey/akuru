<?php

namespace App\Domains\Curriculum\Models;

use Illuminate\Database\Eloquent\Model;

/** A course-year or an allowance top-up a workspace bought; a Finance payable (S10). */
class CurriculumEntitlement extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'amount' => 'decimal:2',
        'starts_on' => 'date',
        'ends_on' => 'date',
        'paid_at' => 'datetime',
        'refunded_at' => 'datetime',
    ];
}
