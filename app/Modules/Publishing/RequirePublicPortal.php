<?php

namespace App\Modules\Publishing;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequirePublicPortal
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(config('publisher.public_portal'), 404);

        return $next($request);
    }
}
