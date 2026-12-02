<?php

namespace App\Domains\Curriculum\Models;

use App\Domains\Curriculum\Enums\WorkspaceStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** One institution's place for its courses (CURRICULUM_BUILD_SPEC §10). */
class CurriculumWorkspace extends Model
{
    protected $fillable = ['name', 'slug', 'owner_user_id', 'settings', 'status', 'created_by'];

    protected function casts(): array
    {
        return [
            'settings' => 'array',
            'status' => WorkspaceStatus::class,
        ];
    }

    public function members(): HasMany
    {
        return $this->hasMany(CurriculumMember::class, 'workspace_id');
    }
}
