<?php

namespace App\Modules\Administration;

use App\Modules\Tenancy\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class PlatformController
{
    public function index(Request $request): Response
    {
        Gate::authorize('manage-platform');
        $current = $request->attributes->get(Tenant::class);

        return Inertia::render('Admin/Platform', [
            'portal' => $current->name,
            'canManage' => Gate::allows('update', $current),
            'portals' => Tenant::query()->with('domains:id,tenant_id,host')->orderBy('id')->paginate(20)
                ->through(fn (Tenant $tenant) => [
                    'id' => $tenant->id,
                    'name' => $tenant->name,
                    'active' => $tenant->active,
                    'domains' => $tenant->domains->pluck('host'),
                    'canChange' => $tenant->id !== $current->id,
                ]),
        ]);
    }

    public function update(Request $request, int $portal): RedirectResponse
    {
        Gate::authorize('manage-platform');
        abort_if($request->attributes->get(Tenant::class)->id === $portal, 403);
        $request->validate(['active' => ['required', 'boolean']]);
        $active = $request->boolean('active');

        DB::transaction(function () use ($request, $portal, $active): void {
            $tenant = Tenant::query()->lockForUpdate()->findOrFail($portal);
            $tenant->forceFill(['active' => $active])->save();
            DB::table('audit_logs')->insert([
                'tenant_id' => $portal,
                'user_id' => $request->user()->id,
                'event' => $active ? 'platform.portal_activated' : 'platform.portal_suspended',
                'created_at' => now(),
            ]);
        });

        return back();
    }
}
