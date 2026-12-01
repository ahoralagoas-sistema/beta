<?php

namespace App\Modules\Publishing;

use App\Modules\Tenancy\Tenant;
use Illuminate\Support\Facades\DB;

class PortalNavigation
{
    public const THEMES = ['litoral' => 'Litoral', 'sertao' => 'Sertão'];

    public const GROUPS = [
        'editorias' => ['label' => 'Editorias', 'name' => 'Editoria'],
        'municipios' => ['label' => 'Municípios', 'name' => 'Município'],
        'autores' => ['label' => 'Autores', 'name' => 'Autoria'],
    ];

    public function links(Tenant $tenant): array
    {
        $menu = $tenant->portal_menu ?? [];
        $ids = collect($menu)->pluck('target')->filter()->all();
        $pages = DB::table('pages')->where(['tenant_id' => $tenant->id, 'published' => true])
            ->whereIn('id', $ids)->pluck('slug', 'id');
        $terms = DB::table('editorial_terms')->where('tenant_id', $tenant->id)->whereIn('id', $ids)
            ->whereIn('kind', array_keys(self::GROUPS))->get(['id', 'kind', 'slug'])->keyBy('id');

        $links = [];
        foreach ($menu as $link) {
            $id = $link['target'] ?? null;
            $url = match ($link['kind']) {
                'home' => '/',
                'search' => '/busca',
                'page' => $pages->has($id) ? '/paginas/'.$pages[$id] : null,
                'term' => $terms->has($id) ? '/'.$terms[$id]->kind.'/'.$terms[$id]->slug : null,
                default => null,
            };
            if ($url !== null) {
                $links[] = ['label' => $link['label'], 'url' => $url];
            }
        }

        return $links;
    }
}
