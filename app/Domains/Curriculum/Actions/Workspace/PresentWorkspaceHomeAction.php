<?php

namespace App\Domains\Curriculum\Actions\Workspace;

use App\Domains\Curriculum\Actions\ResolveCurriculumScopeAction;
use App\Domains\Curriculum\DTOs\CurriculumScope;
use App\Domains\Curriculum\Models\CurriculumMember;

/** The workspace's home: what it is, the person's role in it, and the other workspaces they may switch to. */
class PresentWorkspaceHomeAction
{
    /**
     * @return array{workspace: array{id: int, name: string, role: string, members: int, can_manage_members: bool, can_edit: bool}, workspaces: list<array{id: int, name: string, role: string}>}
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
        ];
    }
}
