<?php

namespace App\Domains\Identity\Actions;

use App\Domains\Identity\Models\UserContact;

/**
 * An account's email or mobile contact, found the ways the course
 * registration looks them up (moved out of CourseRegistrationController,
 * NEXT_WORK_PLAN H6a; the same queries). Identity owns contacts, so other
 * domains ask here instead of querying the table.
 */
class FindUserContactAction
{
    /** By its type and normalised value; with `$verifiedOnly`, only a verified one. */
    public function byValue(string $type, string $value, bool $verifiedOnly = false): ?UserContact
    {
        $query = UserContact::where('type', $type)->where('value', $value);
        if ($verifiedOnly) {
            $query->whereNotNull('verified_at');
        }

        return $query->first();
    }

    public function byId(mixed $id): ?UserContact
    {
        return UserContact::find($id);
    }

    public function byIdOrFail(mixed $id): UserContact
    {
        return UserContact::findOrFail($id);
    }
}
