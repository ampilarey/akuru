<?php

namespace App\Domains\Identity\Actions;

use App\Domains\Identity\Models\User;

/**
 * What tells a set of accounts apart on a screen — name, email, mobile — by
 * id, for a domain that keeps user ids and must not read `users` itself
 * (rule 3). Akuru Curriculum lists a workspace's members with it. The shape
 * is `SearchAccountsAction`'s.
 */
class SummariseAccountsAction
{
    /**
     * @param  list<int>  $ids
     * @return array<int, array{id: int, name: string, email: ?string, mobile: ?string}>
     */
    public function execute(array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if ($ids === []) {
            return [];
        }

        return User::query()
            ->with('contacts')
            ->whereIn('id', $ids)
            ->get()
            ->mapWithKeys(fn (User $user) => [(int) $user->id => [
                'id' => (int) $user->id,
                'name' => (string) $user->name,
                'email' => $user->email ?: $user->contacts->firstWhere('type', 'email')?->value,
                'mobile' => $user->contacts->firstWhere('type', 'mobile')?->value,
            ]])
            ->all();
    }
}
