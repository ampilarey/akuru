<?php

namespace App\Domains\Curriculum\Actions;

use App\Domains\Curriculum\DTOs\CurriculumScope;
use App\Domains\Curriculum\Enums\WorkspaceStatus;
use App\Domains\Curriculum\Models\CurriculumMember;

/**
 * The one door into a curriculum workspace (ADR-049): a person's membership
 * row, in an active workspace. A person in several workspaces works in one
 * at a time — the one they chose (`choose`), remembered in the session, or
 * else the first they joined.
 */
class ResolveCurriculumScopeAction
{
    public const SESSION_KEY = 'curriculum.workspace';

    public function execute(?int $userId, ?int $workspaceId = null): ?CurriculumScope
    {
        if ($userId === null) {
            return null;
        }
        if ($workspaceId === null && app()->bound('session')) {
            $remembered = (int) session()->get(self::SESSION_KEY);
            $workspaceId = $remembered > 0 ? $remembered : null;
        }

        $memberships = $this->memberships($userId);
        $member = ($workspaceId !== null ? $memberships->firstWhere('workspace_id', $workspaceId) : null) ?? $memberships->first();

        return $member === null ? null : new CurriculumScope(
            (int) $member->workspace_id,
            $userId,
            $member->role,
            (string) $member->workspace->name,
            (string) $member->workspace->slug,
        );
    }

    /** Remember the workspace a person chose, if they are a member of it. */
    public function choose(int $userId, int $workspaceId): ?CurriculumScope
    {
        $scope = $this->execute($userId, $workspaceId);
        if ($scope === null || $scope->workspaceId !== $workspaceId) {
            return null;
        }
        session()->put(self::SESSION_KEY, $workspaceId);

        return $scope;
    }

    /**
     * Every active workspace a person belongs to, first joined first.
     *
     * @return list<array{id: int, name: string, role: string}>
     */
    public function workspaces(int $userId): array
    {
        return $this->memberships($userId)
            ->map(fn (CurriculumMember $m) => ['id' => (int) $m->workspace_id, 'name' => (string) $m->workspace->name, 'role' => $m->role->value])
            ->values()->all();
    }

    /** @return \Illuminate\Support\Collection<int, CurriculumMember> */
    private function memberships(int $userId)
    {
        return CurriculumMember::query()
            ->with('workspace')
            ->where('user_id', $userId)
            ->whereHas('workspace', fn ($q) => $q->where('status', WorkspaceStatus::Active->value))
            ->orderBy('id')
            ->get();
    }
}
