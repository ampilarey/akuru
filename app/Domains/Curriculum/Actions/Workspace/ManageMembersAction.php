<?php

namespace App\Domains\Curriculum\Actions\Workspace;

use App\Domains\Curriculum\DTOs\CurriculumScope;
use App\Domains\Curriculum\Enums\MemberRole;
use App\Domains\Curriculum\Models\CurriculumMember;
use App\Domains\Identity\Actions\ResolveUserByIdentifierAction;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

/**
 * The workspace owner adds, re-roles and removes members. A member is an
 * existing Akuru account, found by its email, verified mobile or ID card
 * number. The owner stays owner: their row is never changed or removed
 * here, and nobody else is made owner.
 */
class ManageMembersAction
{
    public function add(CurriculumScope $scope, string $identifier, MemberRole $role): CurriculumMember
    {
        $this->mayManage($scope);
        $this->notOwnerRole($role);
        $user = app(ResolveUserByIdentifierAction::class)->execute($identifier);
        if ($user === null) {
            throw ValidationException::withMessages(['identifier' => __('curriculum.error_no_account')]);
        }
        $exists = CurriculumMember::query()->where('workspace_id', $scope->workspaceId)->where('user_id', $user->id)->exists();
        if ($exists) {
            throw ValidationException::withMessages(['identifier' => __('curriculum.error_already_member')]);
        }

        return CurriculumMember::query()->create([
            'workspace_id' => $scope->workspaceId,
            'user_id' => (int) $user->id,
            'role' => $role->value,
            'added_by' => $scope->userId,
        ]);
    }

    public function changeRole(CurriculumScope $scope, int $memberId, MemberRole $role): void
    {
        $this->mayManage($scope);
        $this->notOwnerRole($role);
        $this->member($scope, $memberId)->update(['role' => $role->value]);
    }

    public function remove(CurriculumScope $scope, int $memberId): void
    {
        $this->mayManage($scope);
        $this->member($scope, $memberId)->delete();
    }

    /** A member of this workspace other than its owner; anything else is not there. */
    private function member(CurriculumScope $scope, int $memberId): CurriculumMember
    {
        $member = CurriculumMember::query()->where('workspace_id', $scope->workspaceId)->whereKey($memberId)->firstOrFail();
        if ($member->role === MemberRole::Owner) {
            throw ValidationException::withMessages(['member' => __('curriculum.error_owner_stays')]);
        }

        return $member;
    }

    private function mayManage(CurriculumScope $scope): void
    {
        if (! $scope->canManageMembers()) {
            throw new AuthorizationException(__('curriculum.error_owner_only'));
        }
    }

    private function notOwnerRole(MemberRole $role): void
    {
        if ($role === MemberRole::Owner) {
            throw ValidationException::withMessages(['role' => __('curriculum.error_one_owner')]);
        }
    }
}
