<?php

namespace App\Domains\Curriculum\Actions\Workspace;

use App\Domains\Curriculum\Actions\ResolveCurriculumScopeAction;
use App\Domains\Curriculum\DTOs\CurriculumScope;
use App\Domains\Curriculum\Models\CurriculumMember;

/** The workspace's home: what it is, the person's role in it, and the other workspaces they may switch to. */
class PresentWorkspaceHomeAction
{
    /**
     * @return array<string, mixed>
     */
    public function execute(CurriculumScope $scope): array
    {
        return [
            'workspace' => [
                'id' => $scope->workspaceId,
                'name' => $scope->workspaceName,
                'role' => $scope->role->value,
                'members' => CurriculumMember::query()->where('workspace_id', $scope->workspaceId)->count(),
                'can_manage_members' => $scope->canManageMembers(),
                'can_edit' => $scope->canEdit(),
            ],
            'workspaces' => app(ResolveCurriculumScopeAction::class)->workspaces($scope->userId),
            // S6: the subjects a revision round has given this person, still to do.
            'outstanding' => app(RoundsAction::class)->outstanding($scope),
            // S2: the latest courses, the rest on the courses page.
            'courses' => array_slice(app(CourseRecordsAction::class)->list($scope), 0, 6),
        ];
    }
}
