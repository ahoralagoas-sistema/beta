<?php

namespace App\Modules\Publishing;

use App\Modules\Tenancy\Tenant;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class SiteAdminController
{
    public function index(Request $request): Response
    {
        $tenant = $this->tenant($request);

        return Inertia::render('Admin/SiteContent', [
            'portal' => $tenant->name,
            'enabled' => (bool) config('publisher.public_portal'),
            'pages' => DB::table('pages')->where('tenant_id', $tenant->id)->orderBy('title')->paginate(15, ['id', 'title', 'slug', 'body', 'published']),
            'targets' => [
                'page' => DB::table('pages')->where('tenant_id', $tenant->id)->orderBy('title')->get(['id', 'title as label']),
                'term' => DB::table('editorial_terms')->where('tenant_id', $tenant->id)->whereIn('kind', array_keys(PortalNavigation::GROUPS))
                    ->orderBy('kind')->orderBy('name')->get(['id', 'name as label', 'kind']),
            ],
            'menu' => $tenant->portal_menu ?? [],
            'status' => $request->session()->get('status'),
        ]);
    }

    public function savePage(Request $request, ?int $page = null): RedirectResponse
    {
        $tenant = $this->tenant($request);
        $query = DB::table('pages')->where('tenant_id', $tenant->id);
        if ($page !== null) {
            abort_unless((clone $query)->where('id', $page)->exists(), 404);
        }

        $unique = Rule::unique('pages')->where('tenant_id', $tenant->id);
        if ($page !== null) {
            $unique->ignore($page);
        }
        $data = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'slug' => ['required', 'string', 'max:160', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $unique],
            'body' => ['required', 'string', 'max:50000'],
            'published' => ['required', 'boolean'],
        ], ['slug.unique' => 'Este slug já está em uso neste portal.']);

        try {
            if ($page === null) {
                DB::table('pages')->insert($data + ['tenant_id' => $tenant->id, 'created_at' => now(), 'updated_at' => now()]);
            } else {
                $query->where('id', $page)->update($data + ['updated_at' => now()]);
            }
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['slug' => 'Este slug já está em uso neste portal.']);
        }

        return back()->with('status', 'Página salva.');
    }

    public function menu(Request $request): RedirectResponse
    {
        $tenant = $this->tenant($request);
        $data = $request->validate([
            'links' => ['present', 'array', 'list', 'max:12'],
            'links.*' => ['required', 'array:label,kind,target'],
            'links.*.label' => ['required', 'string', 'max:70'],
            'links.*.kind' => ['required', Rule::in(['page', 'term', 'home', 'search'])],
            'links.*.target' => ['nullable', 'integer', 'min:1'],
        ]);

        foreach ($data['links'] as $index => &$link) {
            $exists = match ($link['kind']) {
                'page' => DB::table('pages')->where('tenant_id', $tenant->id)->where('id', $link['target'] ?? null)->exists(),
                'term' => DB::table('editorial_terms')->where('tenant_id', $tenant->id)
                    ->whereIn('kind', array_keys(PortalNavigation::GROUPS))->where('id', $link['target'] ?? null)->exists(),
                default => true,
            };
            if (! $exists) {
                throw ValidationException::withMessages(["links.{$index}.target" => 'Selecione uma página ou classificação deste portal.']);
            }
            if (in_array($link['kind'], ['home', 'search'], true)) {
                $link['target'] = null;
            }
        }
        unset($link);

        $tenant->forceFill(['portal_menu' => $data['links']])->save();

        return back()->with('status', 'Menu salvo.');
    }

    private function tenant(Request $request): Tenant
    {
        $tenant = $request->attributes->get(Tenant::class);
        Gate::authorize('update', $tenant);

        return $tenant;
    }
}
