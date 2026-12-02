<?php

namespace App\Domains\Curriculum\Models;

use App\Domains\Curriculum\Enums\TextKind;
use Illuminate\Database\Eloquent\Model;

/** A subject's core or supplementary text. */
class CurriculumText extends Model
{
    protected $fillable = ['workspace_id', 'subject_id', 'kind', 'position', 'author', 'title', 'year', 'publisher', 'edition_note'];

    protected function casts(): array
    {
        return [
            'kind' => TextKind::class,
            'position' => 'integer',
            'year' => 'integer',
        ];
    }
}
