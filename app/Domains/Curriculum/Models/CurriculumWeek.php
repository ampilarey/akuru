<?php

namespace App\Domains\Curriculum\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** One teaching week of a subject: its topic, hours and their blended split. */
class CurriculumWeek extends Model
{
    protected $fillable = ['workspace_id', 'subject_id', 'number', 'topic', 'pedagogy', 'credits', 'learning_hours', 'contact_hours', 'f2f_hours', 'block_label', 'block_hours', 'sync_hours', 'async_hours', 'is_review'];

    protected function casts(): array
    {
        return [
            'number' => 'integer',
            'credits' => 'float',
            'learning_hours' => 'float',
            'contact_hours' => 'float',
            'f2f_hours' => 'float',
            'block_hours' => 'float',
            'sync_hours' => 'float',
            'async_hours' => 'float',
            'is_review' => 'boolean',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(CurriculumWeekItem::class, 'week_id');
    }
}
