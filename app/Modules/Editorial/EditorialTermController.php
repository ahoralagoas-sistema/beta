<?php

namespace App\Modules\Editorial;

use App\Modules\Tenancy\Tenant;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class EditorialTermController
{
    public function index(Request $request, string $kind): Response
    {
        $tenant = $this->managedTenant($request);

        return Inertia::render('Editorial/Terms', [
            'portal' => $tenant->name,
            'kind' => $kind,
            'kinds' => EditorialTerm::KINDS,
            'terms' => EditorialTerm::where(['tenant_id' => $tenant->id, 'kind' => $kind])
                ->select(['id', 'name', 'slug'])->orderBy('name')->orderBy('id')->paginate(25),
            'status' => $request->session()->get('status'),
        ]);
    }

    public function store(Request $request, string $kind): RedirectResponse
    {
        $tenant = $this->managedTenant($request);
        $entry = new EditorialTerm;
        $entry->forceFill(['tenant_id' => $tenant->id, 'kind' => $kind]);

        return $this->persist($request, $entry);
    }

    public function update(Request $request, string $kind, int $term): RedirectResponse
    {
        return $this->persist($request, $this->find($request, $kind, $term));
    }

    public function destroy(Request $request, string $kind, int $term): RedirectResponse
    {
        $entry = $this->find($request, $kind, $term);

        try {
            $entry->delete();
        } catch (QueryException $exception) {
            if (! DB::table('article_terms')->where([
                'tenant_id' => $entry->tenant_id,
                'editorial_term_id' => $entry->id,
            ])->exists()) {
                throw $exception;
            }

            throw ValidationException::withMessages(['term' => 'Remova os vínculos com artigos antes de excluir este item.']);
        }

        return back()->with('status', 'Item excluído.');
    }

    private function managedTenant(Request $request): Tenant
    {
        $tenant = $request->attributes->get(Tenant::class);
        abort_unless($request->user()->hasTenantPermission($tenant, 'portal.manage'), 403);

        return $tenant;
    }

    private function find(Request $request, string $kind, int $id): EditorialTerm
    {
        $tenant = $this->managedTenant($request);

        return EditorialTerm::where(['tenant_id' => $tenant->id, 'kind' => $kind])->findOrFail($id);
    }

    private function persist(Request $request, EditorialTerm $term): RedirectResponse
    {
        $uniqueSlug = Rule::unique('editorial_terms')->where('tenant_id', $term->tenant_id)->where('kind', $term->kind);
        if ($term->exists) {
            $uniqueSlug->ignore($term->id);
        }

        $input = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['required', 'string', 'max:120', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $uniqueSlug],
        ], [
            'name.required' => 'Informe o nome.',
            'slug.required' => 'Informe o slug.',
            'slug.regex' => 'Use letras minúsculas sem acento, números e hífens.',
            'slug.unique' => 'Este slug já está em uso.',
        ]);

        try {
            $term->fill($input)->save();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['slug' => 'Este slug já está em uso.']);
        }

        return back()->with('status', 'Item salvo.');
    }
}
