<?php

namespace App\Modules\Tenancy;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolveTenant
{
    public function handle(Request $request, Closure $next): Response
    {
        $tenant = Tenant::forHost($request->getHost());
        abort_if($tenant === null, 404);

        $request->attributes->set(Tenant::class, $tenant);

        return $next($request);
    }
}
