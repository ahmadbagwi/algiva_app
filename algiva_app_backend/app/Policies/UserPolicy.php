<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function administer(User $actor): bool
    {
        return $actor->active && $actor->hasRole('Superadmin') && $actor->checkPermissionTo('access.manage', 'web');
    }
}
