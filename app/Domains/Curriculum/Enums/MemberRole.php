<?php

namespace App\Domains\Curriculum\Enums;

/**
 * CURRICULUM_BUILD_SPEC §10: what a person may do in a curriculum workspace.
 * The owner runs it, members included; an editor writes courses and
 * subjects; a reviewer reads and comments.
 */
enum MemberRole: string
{
    case Owner = 'owner';
    case Editor = 'editor';
    case Reviewer = 'reviewer';

    public function canEdit(): bool
    {
        return $this !== self::Reviewer;
    }

    public function canManageMembers(): bool
    {
        return $this === self::Owner;
    }
}
