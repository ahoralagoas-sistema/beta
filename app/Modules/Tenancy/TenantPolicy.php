<?php

namespace App\Modules\Tenancy;

use App\Models\User;

class TenantPolicy
{
    public function update(User $user, Tenant $tenant): bool
    {
        return $user->hasTenantPermission($tenant, 'portal.manage');
    }
}
