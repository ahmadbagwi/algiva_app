<?php

namespace App\Policies;

use App\Models\User;

class MasterPolicy
{
    public function manage(User $actor, string $resource): bool
    {
        return $actor->active && $actor->checkPermissionTo('master.manage', 'web')
            && ($actor->hasRole('Superadmin') || ($resource !== 'schools' && $actor->hasRole('Operator')));
    }
}
