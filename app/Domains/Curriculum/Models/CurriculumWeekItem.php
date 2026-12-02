<?php

namespace App\Domains\Curriculum\Models;

use App\Domains\Curriculum\Enums\WeekItemKind;
use Illuminate\Database\Eloquent\Model;

/** A subtopic, lesson objective or reading under a week. */
class CurriculumWeekItem extends Model
{
    public $timestamps = false;

    protected $fillable = ['workspace_id', 'week_id', 'kind', 'position', 'text', 'pages'];

    protected function casts(): array
    {
        return [
            'kind' => WeekItemKind::class,
            'position' => 'integer',
        ];
    }
}
