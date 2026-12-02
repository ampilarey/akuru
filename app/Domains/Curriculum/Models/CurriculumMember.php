<?php

namespace App\Domains\Curriculum\Models;

use App\Domains\Curriculum\Enums\MemberRole;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A person's place in a workspace, and their role there. */
class CurriculumMember extends Model
{
    protected $fillable = ['workspace_id', 'user_id', 'role', 'added_by'];

    protected function casts(): array
    {
        return ['role' => MemberRole::class];
    }

    public function workspace(): BelongsTo
    {
        return $this->belongsTo(CurriculumWorkspace::class, 'workspace_id');
    }
}
