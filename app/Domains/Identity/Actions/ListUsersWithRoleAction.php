<?php

namespace App\Domains\Identity\Actions;

use App\Domains\Identity\Models\User;

/**
 * Accounts holding a role, for other domains' counts and pickers
 * (NEXT_WORK_PLAN H7b), so they need not name Identity's model.
 */
class ListUsersWithRoleAction
{
    /** @param  string|list<string>  $roles */
    public function count(string|array $roles): int
    {
        return User::role($roles)->count();
    }

    /**
     * @param  string|list<string>  $roles
     * @return list<int|string>
     */
    public function ids(string|array $roles): array
    {
        return User::role($roles)->pluck('id')->toArray();
    }

    /** @param  string|list<string>  $roles */
    public function users(string|array $roles): \Illuminate\Support\Collection
    {
        return User::role($roles)->get();
    }

    /**
     * @param  string|list<string>  $roles
     * @return list<array{id: int, name: string}>
     */
    public function options(string|array $roles): array
    {
        return User::role($roles)->get()
            ->map(fn (User $user): array => ['id' => (int) $user->id, 'name' => (string) $user->name])
            ->values()
            ->all();
    }
}
