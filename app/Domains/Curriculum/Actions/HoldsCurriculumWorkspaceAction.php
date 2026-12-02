<?php

namespace App\Domains\Curriculum\Actions;

use App\Domains\Curriculum\Enums\WorkspaceStatus;
use App\Domains\Curriculum\Models\CurriculumMember;

/**
 * Whether a person belongs to an active curriculum workspace: the fact that
 * puts *Curriculum* in their workspace switcher, as an enrolment puts *My
 * learning* there (`ResolveWorkspacesAction`). No role grants it.
 */
class HoldsCurriculumWorkspaceAction
{
    public function execute(int $userId): bool
    {
        return CurriculumMember::query()
            ->where('user_id', $userId)
            ->whereHas('workspace', fn ($q) => $q->where('status', WorkspaceStatus::Active->value))
            ->exists();
    }
}
