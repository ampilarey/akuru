<?php

namespace App\Domains\Curriculum\Actions\Workspace;

use App\Domains\Curriculum\DTOs\CurriculumScope;
use App\Domains\Curriculum\Models\CurriculumMember;
use App\Domains\Identity\Actions\SummariseAccountsAction;

/** A workspace's members, owner first, each with what tells them apart. */
class ListMembersAction
{
    /**
     * @return list<array{id: int, user_id: int, name: string, email: ?string, mobile: ?string, role: string, is_you: bool, added_at: string}>
     */
    public function execute(CurriculumScope $scope): array
    {
        $members = CurriculumMember::query()->where('workspace_id', $scope->workspaceId)->orderBy('id')->get();
        $accounts = app(SummariseAccountsAction::class)->execute($members->pluck('user_id')->all());
        $order = ['owner' => 0, 'editor' => 1, 'reviewer' => 2];

        return $members
            ->map(fn (CurriculumMember $m) => [
                'id' => (int) $m->id,
                'user_id' => (int) $m->user_id,
                'name' => $accounts[$m->user_id]['name'] ?? '—',
                'email' => $accounts[$m->user_id]['email'] ?? null,
                'mobile' => $accounts[$m->user_id]['mobile'] ?? null,
                'role' => $m->role->value,
                'is_you' => (int) $m->user_id === $scope->userId,
                'added_at' => $m->created_at?->format('Y-m-d') ?? '',
            ])
            ->sortBy(fn (array $row) => [$order[$row['role']] ?? 9, $row['id']])
            ->values()->all();
    }
}
