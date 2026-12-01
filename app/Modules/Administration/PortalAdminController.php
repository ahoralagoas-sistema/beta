<?php

namespace App\Modules\Administration;

use App\Modules\Publishing\PortalNavigation;
use App\Modules\Tenancy\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class PortalAdminController
{
    public function dashboard(Request $request): Response
    {
        $tenant = $request->attributes->get(Tenant::class);
        $canManage = Gate::allows('update', $tenant);

        return Inertia::render('Admin/Dashboard', [
            'portal' => $tenant->name,
            'name' => $request->user()->name,
            'canManage' => $canManage,
            'canManagePlatform' => Gate::allows('manage-platform'),
            'memberCount' => $canManage ? DB::table('memberships')->where('tenant_id', $tenant->id)->count() : null,
        ]);
    }

    public function settings(Request $request): Response
    {
        $tenant = $request->attributes->get(Tenant::class);
        Gate::authorize('update', $tenant);

        return Inertia::render('Admin/Settings', [
            'portal' => $tenant->name,
            'name' => $tenant->name,
            'tagline' => $tenant->tagline,
            'newsletterUrl' => $tenant->newsletter_url,
            'theme' => $tenant->portal_theme,
            'themes' => PortalNavigation::THEMES,
            'canManagePlatform' => Gate::allows('manage-platform'),
            'status' => $request->session()->get('status'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $tenant = $request->attributes->get(Tenant::class);
        Gate::authorize('update', $tenant);
        $values = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'tagline' => ['nullable', 'string', 'max:180'],
            'newsletter_url' => ['nullable', 'string', 'max:500', 'url:https'],
            'portal_theme' => ['sometimes', Rule::in(array_keys(PortalNavigation::THEMES))],
        ], [
            'name.required' => 'Informe o nome do portal.',
            'name.max' => 'O nome deve ter no máximo 120 caracteres.',
            'tagline.max' => 'A descrição deve ter no máximo 180 caracteres.',
        ]);

        DB::transaction(function () use ($request, $tenant, $values): void {
            $tenant->forceFill($values)->save();
            DB::table('audit_logs')->insert([
                'tenant_id' => $tenant->id,
                'user_id' => $request->user()->id,
                'event' => 'portal.settings_updated',
                'created_at' => now(),
            ]);
        });

        return redirect()->route('admin.settings')->with('status', 'Configurações salvas.');
    }
}
