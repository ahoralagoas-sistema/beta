<?php

namespace App\Modules\Publishing;

use App\Modules\Tenancy\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class PortalFailure
{
    public function __construct(private readonly PortalSeo $seo, private readonly PortalNavigation $navigation) {}

    public function notFound(Request $request): ?Response
    {
        if (! config('publisher.public_portal') || ! $request->isMethodSafe() || $request->expectsJson() ||
            $request->header('X-Inertia') || $request->is('admin', 'admin/*', 'api', 'api/*', 'build/*', 'imagens/*', 'sitemaps/*')) {
            return null;
        }
        $tenant = $request->attributes->get(Tenant::class) ?? Tenant::forHost($request->getHost());
        if ($tenant === null) {
            return null;
        }
        $path = $request->getPathInfo();
        $item = DB::table('redirects')->where(['tenant_id' => $tenant->id, 'source' => $path])->first(['destination', 'code']);
        if ($item !== null) {
            return redirect()->to($item->destination, (int) $item->code);
        }

        return response()->view('portal.404', [
            'title' => 'Página não encontrada',
            'tenant' => $tenant,
            'menu' => $this->navigation->links($tenant),
            'seo' => $this->seo->listing($tenant, '/', 'Página não encontrada', noIndex: true),
        ], 404);
    }
}
