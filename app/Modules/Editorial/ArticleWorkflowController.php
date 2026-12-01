<?php

namespace App\Modules\Editorial;

use App\Modules\Tenancy\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ArticleWorkflowController
{
    public function show(Request $request, int $article, ArticleWorkflow $workflow): Response
    {
        $tenant = $request->attributes->get(Tenant::class);
        $draft = Article::where('tenant_id', $tenant->id)->findOrFail($article);
        Gate::authorize('view', [$draft, $tenant]);
        $manager = $request->user()->hasTenantPermission($tenant, 'portal.manage');
        $history = DB::table('article_transitions')->where(['tenant_id' => $tenant->id, 'article_id' => $draft->id])
            ->orderByDesc('id')->paginate(20, ['id', 'event', 'note', 'created_at'])->through(function ($item) {
                $item->event = ArticleWorkflow::EVENTS[$item->event];
                $item->created_at = Carbon::parse($item->created_at)->timezone(Article::EDITORIAL_TIMEZONE)->format('d/m/Y H:i');

                return $item;
            });

        return Inertia::render('Editorial/Workflow', [
            'portal' => $tenant->name,
            'canManage' => $manager,
            'article' => [
                'id' => $draft->id,
                'title' => $draft->title,
                'status' => $draft->status,
                'label' => ArticleWorkflow::STATUSES[$draft->status],
                'revision' => $draft->revision,
                'publishAt' => $draft->publish_at?->timezone(Article::EDITORIAL_TIMEZONE)->format('d/m/Y H:i'),
                'breakingUntil' => $draft->breaking_until?->isFuture() ? $draft->breaking_until->timezone(Article::EDITORIAL_TIMEZONE)->format('d/m/Y H:i') : null,
                'publishedAt' => $draft->published_at?->timezone(Article::EDITORIAL_TIMEZONE)->format('d/m/Y H:i'),
            ],
            'available' => $workflow->available($draft, $manager),
            'actions' => ArticleWorkflow::ACTIONS,
            'history' => $history,
            'status' => $request->session()->get('status'),
        ]);
    }

    public function update(Request $request, int $article, ArticleWorkflow $workflow): RedirectResponse
    {
        $tenant = $request->attributes->get(Tenant::class);
        $input = $request->validate([
            'action' => ['required', Rule::in(array_keys(ArticleWorkflow::ACTIONS))],
            'revision' => ['required', 'integer', 'min:0'],
            'publish_at' => ['required_if:action,schedule', 'nullable', 'date_format:Y-m-d\TH:i'],
            'hours' => ['required_if:action,breaking_on', 'nullable', 'integer', 'min:1', 'max:24'],
            'title' => ['required_if:action,correct', 'nullable', 'string', 'max:180'],
            'note' => ['required_if:action,correct,changes', 'nullable', 'string', 'max:2000'],
        ], [
            'publish_at.required_if' => 'Informe a data e hora de publicação.',
            'note.required_if' => 'Informe a justificativa.',
            'title.required_if' => 'Informe o título corrigido.',
        ]);

        DB::transaction(function () use ($request, $workflow, $tenant, $article, $input): void {
            $this->activeTenant($tenant);
            $draft = Article::query()->where('tenant_id', $tenant->id)->lockForUpdate()->findOrFail($article);
            Gate::authorize('view', [$draft, $tenant]);
            $manager = $request->user()->hasTenantPermission($tenant, 'portal.manage');
            $workflow->apply($draft, $tenant, $request->user(), $input, $manager);
        }, attempts: 3);

        return redirect()->route('editorial.workflow', $article)->with('status', 'Fluxo editorial atualizado.');
    }

    public function bulk(Request $request, ArticleWorkflow $workflow): RedirectResponse
    {
        $tenant = $request->attributes->get(Tenant::class);
        $actor = $request->user();
        abort_unless($actor->hasTenantPermission($tenant, 'portal.manage'), 403);
        $input = $request->validate([
            'action' => ['required', Rule::in(['archive', 'trash', 'restore'])],
            'articles' => ['required', 'array', 'list', 'min:1', 'max:25'],
            'articles.*' => ['required', 'integer', 'min:1', 'distinct'],
        ]);

        DB::transaction(function () use ($actor, $workflow, $tenant, $input): void {
            $this->activeTenant($tenant);
            $articles = Article::query()->where('tenant_id', $tenant->id)->whereIn('id', $input['articles'])
                ->orderBy('id')->lockForUpdate()->get();
            abort_unless($articles->count() === count($input['articles']), 404);
            foreach ($articles as $draft) {
                $workflow->apply($draft, $tenant, $actor, $input, manager: true);
            }
        }, attempts: 3);

        return back()->with('status', 'Ação em lote concluída.');
    }

    private function activeTenant(Tenant $tenant): void
    {
        abort_if(Tenant::where('active', true)->lockForUpdate()->find($tenant->id) === null, 404);
    }
}
