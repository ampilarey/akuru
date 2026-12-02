<?php

namespace App\Domains\Curriculum\Models;

use Illuminate\Database\Eloquent\Model;

/** Part A of MQA's programme document — the institution's own sections, once per workspace (S11). */
class CurriculumInstitution extends Model
{
    protected $table = 'curriculum_institution_sections';

    protected $fillable = ['workspace_id', 'sections', 'updated_by'];

    protected function casts(): array
    {
        return ['sections' => 'array'];
    }
}
