<?php

namespace App\Modules\Identity;

use App\Models\User;
use App\Modules\Tenancy\Tenant;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTenantIdentity
{
    public const SESSION_TENANT = 'publisher.auth_tenant';

    public const CHALLENGE_TENANT = 'publisher.challenge_tenant';

    public function handle(Request $request, Closure $next): Response
    {
        $tenant = $request->attributes->get(Tenant::class);
        $user = $request->user();
        if ($request->routeIs('login.store')) {
            $request->merge(['remember' => false]);
            $request->session()->forget(['publisher.second_factor', self::CHALLENGE_TENANT, 'login.id', 'login.remember']);
        }

        if ($user !== null) {
            abort_unless($request->session()->get(self::SESSION_TENANT) === $tenant->id, 403);
            abort_unless($request->routeIs('logout') || $user->hasTenantPermission($tenant, 'portal.access'), 403);
        }

        if ($request->routeIs('two-factor.login*') && $request->session()->has('login.id')) {
            abort_unless($request->session()->get(self::CHALLENGE_TENANT) === $tenant->id, 403);
            abort_unless(User::find($request->session()->get('login.id'))?->hasTenantPermission($tenant, 'portal.access'), 403);
        }

        $response = $next($request);
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }
}
