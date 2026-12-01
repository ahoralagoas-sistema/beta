<?php

namespace App\Modules\Publishing;

use App\Modules\Editorial\Article;
use App\Modules\Tenancy\Tenant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class HomeAdminController
{
    public function __construct(private readonly PortalArticles $articles, private readonly PortalController $portal) {}

    public function index(Request $request): Response
    {
        $tenant = $this->tenant($request);
        $selected = $request->validate(['version' => ['nullable', 'integer', 'min:1']]);
        $layout = isset($selected['version'])
            ? HomeLayout::forPortal($tenant)->findOrFail($selected['version'])
            : HomeLayout::forPortal($tenant)->latest('id')->first();
        $pins = collect($layout?->blocks ?? [])->where('type', 'pinned')->pluck('articles')->flatten()->unique();
        $revisions = HomeLayout::forPortal($tenant)->latest('id')->paginate(15, ['id', 'created_at', 'activated_at', 'scheduled_for'])
            ->through(fn (HomeLayout $version) => [
                'id' => $version->id,
                'createdAt' => HomeLayout::displayTime($version->created_at),
                'activatedAt' => HomeLayout::displayTime($version->activated_at),
                'scheduledFor' => HomeLayout::displayTime($version->scheduled_for),
                'active' => $tenant->home_layout_id === $version->id,
            ])->withQueryString();

        return Inertia::render('Admin/HomeManager', [
            'portal' => $tenant->name,
            'selectedId' => $layout?->id,
            'blocks' => $layout?->blocks ?? [],
            'articles' => Article::where('tenant_id', $tenant->id)->whereIn('id', $pins)->get(['id', 'title']),
            'categories' => DB::table('editorial_terms')->where(['tenant_id' => $tenant->id, 'kind' => 'editorias'])->orderBy('name')->get(['id', 'name']),
            'versions' => $revisions,
            'status' => $request->session()->get('status'),
        ]);
    }

    public function options(Request $request): JsonResponse
    {
        $tenant = $this->tenant($request);
        $input = $request->validate(['q' => ['nullable', 'string', 'max:120']]);

        return response()->json($this->articles->published($tenant)
            ->when(isset($input['q']), fn ($query) => $query->whereLike('title', '%'.$input['q'].'%'))
            ->latest('published_at')->limit(30)->get(['id', 'title']));
    }

    public function store(Request $request): RedirectResponse
    {
        $tenant = $this->tenant($request);
        $data = $request->validate([
            'blocks' => ['present', 'array', 'list', 'max:12'],
            'blocks.*' => ['required', 'array:type,title,limit,category_id,articles'],
            'blocks.*.type' => ['required', Rule::in(['latest', 'pinned', 'category'])],
            'blocks.*.title' => ['required', 'string', 'max:80'],
            'blocks.*.limit' => ['required', 'integer', 'min:1', 'max:10'],
            'blocks.*.category_id' => ['nullable', 'integer', 'min:1'],
            'blocks.*.articles' => ['sometimes', 'array', 'list', 'max:10'],
            'blocks.*.articles.*' => ['required', 'integer', 'min:1'],
        ]);
        $blocks = [];
        foreach ($data['blocks'] as $index => $input) {
            $block = ['type' => $input['type'], 'title' => $input['title'], 'limit' => (int) $input['limit']];
            if ($input['type'] === 'category') {
                $id = (int) ($input['category_id'] ?? 0);
                if (! DB::table('editorial_terms')->where(['id' => $id, 'tenant_id' => $tenant->id, 'kind' => 'editorias'])->exists()) {
                    throw ValidationException::withMessages(["blocks.{$index}.category_id" => 'Escolha uma editoria deste portal.']);
                }
                $block['category_id'] = $id;
            }
            if ($input['type'] === 'pinned') {
                $ids = array_values(array_unique(array_map('intval', $input['articles'] ?? [])));
                if ($ids === [] || $this->articles->published($tenant)->whereIn('id', $ids)->count() !== count($ids)) {
                    throw ValidationException::withMessages(["blocks.{$index}.articles" => 'Fixe apenas notícias publicadas deste portal.']);
                }
                $block['articles'] = array_slice($ids, 0, $block['limit']);
            }
            $blocks[] = $block;
        }

        $layout = new HomeLayout;
        $layout->forceFill(['tenant_id' => $tenant->id, 'blocks' => $blocks, 'created_at' => now()])->save();

        return redirect()->route('portal.home-manager', ['version' => $layout->id])->with('status', 'Versão da home salva.');
    }

    public function activate(Request $request, int $version): RedirectResponse
    {
        $tenant = $this->tenant($request);
        $data = $request->validate(['scheduled_for' => ['nullable', 'date_format:Y-m-d\TH:i']]);
        $date = isset($data['scheduled_for']) ? Carbon::createFromFormat('Y-m-d\TH:i', $data['scheduled_for'], Article::EDITORIAL_TIMEZONE)->utc() : null;
        if ($date?->lessThanOrEqualTo(now())) {
            throw ValidationException::withMessages(['scheduled_for' => 'Informe uma data futura.']);
        }

        DB::transaction(function () use ($tenant, $version, $date): void {
            $locked = Tenant::where('active', true)->lockForUpdate()->findOrFail($tenant->id);
            $layout = HomeLayout::forPortal($locked)->findOrFail($version);
            HomeLayout::forPortal($locked)->whereNotNull('scheduled_for')->update(['scheduled_for' => null]);
            $layout->refresh();

            if ($date === null) {
                $layout->activate($locked);
            } else {
                $layout->forceFill(['scheduled_for' => $date])->save();
            }
        });

        return back()->with('status', $date === null ? 'Home ativada.' : 'Home agendada.');
    }

    public function preview(Request $request, int $version): HttpResponse
    {
        $tenant = $this->tenant($request);
        $layout = HomeLayout::forPortal($tenant)->findOrFail($version);

        return response($this->portal->home($tenant, $layout, preview: true))->header('X-Robots-Tag', 'noindex, nofollow');
    }

    private function tenant(Request $request): Tenant
    {
        $tenant = $request->attributes->get(Tenant::class);
        Gate::authorize('update', $tenant);

        return $tenant;
    }
}
