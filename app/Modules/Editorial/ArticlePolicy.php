<?php

namespace App\Modules\Editorial;

use App\Models\User;
use App\Modules\Tenancy\Tenant;

class ArticlePolicy
{
    public function update(User $user, Article $article, Tenant $tenant): bool
    {
        return $article->tenant_id === $tenant->id && $article->status === 'draft'
            && ($article->created_by === $user->id || $user->hasTenantPermission($tenant, 'portal.manage'));
    }
}
