<?php

namespace App\Modules\Editorial;

use App\Models\User;
use App\Modules\Tenancy\Tenant;

class ArticlePolicy
{
    public function view(User $user, Article $article, Tenant $tenant): bool
    {
        return $article->tenant_id === $tenant->id
            && ($article->created_by === $user->id || $user->hasTenantPermission($tenant, 'portal.manage'));
    }

    public function update(User $user, Article $article, Tenant $tenant): bool
    {
        return $article->status === 'draft' && $this->view($user, $article, $tenant);
    }
}
