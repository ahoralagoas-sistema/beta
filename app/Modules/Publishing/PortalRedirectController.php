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

class PortalRedirectController
{
    public function index(Request $request): Response
    {
        $tenant = $this->tenant($request);

        return Inertia::render('Admin/Redirects', [
            'portal' => $tenant->name,
            'redirects' => DB::table('redirects')->where('tenant_id', $tenant->id)->orderBy('source')->paginate(25, ['id', 'source', 'destination', 'code']),
            'status' => $request->session()->get('status'),
        ]);
    }

    public function save(Request $request, ?int $item = null): RedirectResponse
    {
        $tenant = $this->tenant($request);
        $unique = Rule::unique('redirects')->where('tenant_id', $tenant->id);
        if ($item !== null) {
            abort_unless(DB::table('redirects')->where(['tenant_id' => $tenant->id, 'id' => $item])->exists(), 404);
            $unique->ignore($item);
        }
        $data = $request->validate([
            'source' => ['required', 'string', 'max:240', 'regex:#^/(?:[a-zA-Z0-9][a-zA-Z0-9._-]*/)*[a-zA-Z0-9][a-zA-Z0-9._-]*$#D', $unique],
            'destination' => ['required', 'string', 'max:240', 'different:source', 'regex:#^/(?:noticias|busca|(?:(?:noticias|paginas|editorias|autores|municipios)/[a-z0-9]+(?:-[a-z0-9]+)*))?$#D'],
            'code' => ['required', 'integer', Rule::in([301, 302])],
        ], [
            'source.regex' => 'Informe um caminho antigo iniciado por /.',
            'source.unique' => 'Já existe um redirecionamento na origem.',
            'destination.regex' => 'Informe um endereço público interno do portal.',
            'destination.different' => 'A origem e o destino devem ser diferentes.',
        ]);

        if (preg_match('#^/(?:admin|api|build|imagens|sitemaps|up|robots\.txt|sitemap(?:-noticias|-imagens)?\.xml|rss\.xml)(?:$|/)#i', $data['source'])) {
            throw ValidationException::withMessages(['source' => 'Este endereço é uma rota reservada da aplicação.']);
        }

        // Redirecionamentos não se encadeiam. O destino deve ser a URL final.
        try {
            DB::transaction(function () use ($tenant, $item, $data): void {
                Tenant::query()->lockForUpdate()->findOrFail($tenant->id);
                $existing = DB::table('redirects')->where('tenant_id', $tenant->id);
                if ((clone $existing)->where('source', $data['destination'])->exists() ||
                    (clone $existing)->where('destination', $data['source'])->exists()) {
                    throw ValidationException::withMessages(['destination' => 'Escolha o destino final, sem criar uma cadeia de redirecionamentos.']);
                }
                if ($item === null) {
                    $existing->insert($data + ['tenant_id' => $tenant->id]);
                } else {
                    $existing->where('id', $item)->update($data);
                }
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['source' => 'Já existe um redirecionamento na origem.']);
        }

        return back()->with('status', 'Redirecionamento salvo.');
    }

    public function destroy(Request $request, int $item): RedirectResponse
    {
        $tenant = $this->tenant($request);
        $deleted = DB::table('redirects')->where(['tenant_id' => $tenant->id, 'id' => $item])->delete();
        abort_if($deleted === 0, 404);

        return back()->with('status', 'Redirecionamento removido.');
    }

    private function tenant(Request $request): Tenant
    {
        $tenant = $request->attributes->get(Tenant::class);
        Gate::authorize('update', $tenant);

        return $tenant;
    }
}
