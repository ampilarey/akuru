<?php

namespace App\Domains\Curriculum\DTOs;

use App\Domains\Curriculum\Enums\MemberRole;

/**
 * Who is acting, in which curriculum workspace, as what (ADR-049).
 *
 * Every workspace Action takes one of these as its first argument and reads
 * and writes only rows whose `workspace_id` is `$workspaceId`. The only way to
 * get one is `ResolveCurriculumScopeAction`, which reads the membership row —
 * so "may this person see this course" has one answer, as `VendorScope` is
 * for shops. `CurriculumScopeIsTheOnlyDoorTest` holds the domain to it.
 */
final readonly class CurriculumScope
{
    public function __construct(
        public int $workspaceId,
        public int $userId,
        public MemberRole $role,
        public string $workspaceName,
        public string $workspaceSlug,
    ) {}

    public function canEdit(): bool
    {
        return $this->role->canEdit();
    }

    public function canManageMembers(): bool
    {
        return $this->role->canManageMembers();
    }
}
