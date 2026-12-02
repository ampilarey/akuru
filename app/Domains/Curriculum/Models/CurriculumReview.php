<?php

namespace App\Domains\Curriculum\Models;

use App\Domains\Curriculum\Enums\ReviewBody;
use App\Domains\Curriculum\Enums\ReviewStatus;
use Illuminate\Database\Eloquent\Model;

/** A review comment on a course or one of its subjects, with its reply (S6). */
class CurriculumReview extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'body' => ReviewBody::class,
        'status' => ReviewStatus::class,
        'replied_at' => 'datetime',
        'closed_at' => 'datetime',
    ];
}
