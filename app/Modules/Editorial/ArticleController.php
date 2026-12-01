<?php

namespace App\Modules\Editorial;

use App\Modules\Tenancy\Tenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ArticleController
{
    public function index(Request $request): Response
    {
        $tenant = $request->attributes->get(Tenant::class);
        $manager = $this->isManager($request);
        $filter = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(array_keys(ArticleWorkflow::STATUSES))],
        ]);
        $articles = Article::where('tenant_id', $tenant->id)
            ->when(! $manager, fn (Builder $query) => $query->where('created_by', $request->user()->id))
            ->when(isset($filter['status']), fn (Builder $query) => $query->where('status', $filter['status']))
            ->when(isset($filter['q']), fn (Builder $query) => $query->where(function (Builder $search) use ($filter): void {
                $needle = '%'.$filter['q'].'%';
                $search->whereLike('title', $needle)->orWhereLike('slug', $needle);
            }));

        return Inertia::render('Editorial/Index', [
            'portal' => $tenant->name,
            'canManage' => $manager,
            'filters' => $filter,
            'statuses' => ArticleWorkflow::STATUSES,
            'articles' => $articles->orderByDesc('id')->paginate(25, ['id', 'title', 'slug', 'status'])->withQueryString(),
            'status' => $request->session()->get('status'),
        ]);
    }

    public function create(Request $request): Response
    {
        return $this->form($request);
    }

    public function store(Request $request): RedirectResponse
    {
        $article = new Article;
        $article->forceFill([
            'tenant_id' => $request->attributes->get(Tenant::class)->id,
            'created_by' => $request->user()->id,
        ]);

        return $this->persist($request, $article);
    }

    public function show(Request $request, int $article): Response|RedirectResponse
    {
        $draft = $this->findVisible($request, $article);
        if ($draft->status !== 'draft') {
            return redirect()->route('editorial.workflow', $article);
        }

        return $this->form($request, $draft);
    }

    public function update(Request $request, int $article): RedirectResponse
    {
        return $this->persist($request, $this->find($request, $article));
    }

    public function destroy(Request $request, int $article, ArticleWorkflow $workflow): RedirectResponse
    {
        DB::transaction(function () use ($request, $article, $workflow): void {
            $tenant = $request->attributes->get(Tenant::class);
            abort_if(Tenant::where('active', true)->lockForUpdate()->find($tenant->id) === null, 404);
            $draft = $this->articles($request)->lockForUpdate()->findOrFail($article);
            Gate::authorize('update', [$draft, $tenant]);
            $workflow->apply($draft, $tenant, $request->user(), ['action' => 'trash'], $this->isManager($request));
        }, attempts: 3);

        return redirect()->route('editorial.articles')->with('status', 'Rascunho movido para a lixeira.');
    }

    public function content(Request $request, int $article): JsonResponse
    {
        $draft = $this->find($request, $article);
        $input = $request->validate([
            'content' => ['required', 'array'],
            'revision' => ['required', 'integer', 'min:0'],
        ]);
        $content = (new ArticleDocument($request->getHost(), $draft->tenant_id))->validate($input['content']);

        $revision = DB::transaction(function () use ($request, $draft, $input, $content): int {
            $fresh = $this->articles($request)->lockForUpdate()->findOrFail($draft->id);
            abort_if($fresh->revision !== (int) $input['revision'], 409, 'O rascunho foi alterado em outra sessão.');
            ArticleVersion::capture($fresh);
            $fresh->content = $content;
            $fresh->revision++;
            $fresh->save();
            $fresh->syncMedia();

            return $fresh->revision;
        });

        return response()->json(['revision' => $revision]);
    }

    public function preview(Request $request, int $article): \Illuminate\Http\Response
    {
        $draft = $this->findVisible($request, $article);
        abort_if($draft->status === 'trashed', 404);

        return response()->view('editorial.preview', [
            'article' => $draft,
            'formatted' => $draft->content === null ? null : (new ArticlePreview)->forTenant($draft->tenant_id, $draft->content)->render($draft->content),
        ], headers: [
            'X-Robots-Tag' => 'noindex, nofollow',
            'Referrer-Policy' => 'no-referrer',
            'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'; img-src 'self' https:; frame-src https://www.youtube-nocookie.com; base-uri 'none'; form-action 'none'; frame-ancestors 'none'",
        ]);
    }

    private function findVisible(Request $request, int $id): Article
    {
        $tenant = $request->attributes->get(Tenant::class);
        $article = Article::where('tenant_id', $tenant->id)->findOrFail($id);
        Gate::authorize('view', [$article, $tenant]);

        return $article;
    }

    private function find(Request $request, int $id): Article
    {
        $article = $this->articles($request)->findOrFail($id);
        Gate::authorize('update', [$article, $request->attributes->get(Tenant::class)]);

        return $article;
    }

    private function articles(Request $request): Builder
    {
        return Article::where([
            'tenant_id' => $request->attributes->get(Tenant::class)->id,
            'status' => 'draft',
        ]);
    }

    private function isManager(Request $request): bool
    {
        return $request->user()->hasTenantPermission($request->attributes->get(Tenant::class), 'portal.manage');
    }

    private function form(Request $request, ?Article $article = null): Response
    {
        $tenant = $request->attributes->get(Tenant::class);
        $selected = $article?->terms()->get(['editorial_terms.id', 'kind'])->groupBy('kind');
        $form = $article?->only($article->getFillable()) ?? [];
        $form['revision'] = $article?->revision ?? 0;
        $form['planned_at'] = $article?->planned_at?->timezone(Article::EDITORIAL_TIMEZONE)->format('Y-m-d\TH:i');
        $form['category_id'] = $selected?->get('editorias')?->first()?->id;
        $form['location_id'] = $selected?->get('municipios')?->first()?->id;
        $form['author_ids'] = $selected?->get('autores')?->pluck('id')->all() ?? [];
        $form['tag_ids'] = $selected?->get('tags')?->pluck('id')->all() ?? [];

        return Inertia::render('Editorial/ArticleForm', [
            'portal' => $tenant->name,
            'canManage' => $this->isManager($request),
            'articleId' => $article?->id,
            'initial' => $form,
            'terms' => EditorialTerm::where('tenant_id', $tenant->id)->orderBy('name')
                ->get(['id', 'name', 'kind'])->groupBy('kind'),
            'status' => $request->session()->get('status'),
        ]);
    }

    private function persist(Request $request, Article $article): RedirectResponse
    {
        $uniqueSlug = Rule::unique('articles')->where('tenant_id', $article->tenant_id);
        if ($article->exists) {
            $uniqueSlug->ignore($article->id);
        }

        $data = $request->validate([
            'content' => ['sometimes', 'array'],
            'revision' => ['required_with:content', 'integer', 'min:0'],
            'title' => ['required', 'string', 'max:180'],
            'slug' => ['required', 'string', 'max:180', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $uniqueSlug],
            'subtitle' => ['nullable', 'string', 'max:240'],
            'eyebrow' => ['nullable', 'string', 'max:80'],
            'summary' => ['nullable', 'string', 'max:2000'],
            'body' => ['nullable', 'string', 'max:50000'],
            'sources' => ['nullable', 'string', 'max:4000'],
            'credits' => ['nullable', 'string', 'max:4000'],
            'rights' => ['nullable', 'string', 'max:4000'],
            'seo_title' => ['nullable', 'string', 'max:160'],
            'seo_description' => ['nullable', 'string', 'max:320'],
            'planned_at' => ['nullable', 'date_format:Y-m-d\TH:i'],
            'custom_fields' => ['sometimes', 'array', 'list', 'max:20'],
            'custom_fields.*' => ['required', 'array:key,value'],
            'custom_fields.*.key' => ['required', 'string', 'max:80', 'distinct:ignore_case'],
            'custom_fields.*.value' => ['nullable', 'string', 'max:1000'],
            'category_id' => ['nullable', 'integer', 'min:1'],
            'location_id' => ['nullable', 'integer', 'min:1'],
            'author_ids' => ['sometimes', 'array', 'list', 'max:20'],
            'author_ids.*' => ['required', 'integer', 'distinct', 'min:1'],
            'tag_ids' => ['sometimes', 'array', 'list', 'max:30'],
            'tag_ids.*' => ['required', 'integer', 'distinct', 'min:1'],
        ], [
            'title.required' => 'Informe o título.',
            'slug.required' => 'Informe o slug.',
            'slug.regex' => 'Use letras minúsculas sem acento, números e hífens.',
            'slug.unique' => 'Este slug já está em uso neste portal.',
            'planned_at.date_format' => 'Informe uma data e hora válidas.',
        ]);

        if (array_key_exists('content', $data)) {
            $data['content'] = (new ArticleDocument($request->getHost(), $article->tenant_id))->validate($data['content']);
        }

        try {
            DB::transaction(function () use ($request, $article, $data): void {
                $draft = $article->exists ? $this->articles($request)->lockForUpdate()->findOrFail($article->id) : $article;
                if ($draft->exists && array_key_exists('revision', $data) && $draft->revision !== (int) $data['revision']) {
                    throw ValidationException::withMessages(['revision' => 'O rascunho foi alterado em outra sessão. Reabra a matéria antes de salvar.']);
                }
                $termIds = $this->termIds($draft, $data);
                if ($draft->exists) {
                    ArticleVersion::capture($draft);
                }
                $draft->fill(Arr::except($data, ['category_id', 'location_id', 'author_ids', 'tag_ids', 'planned_at', 'revision']));
                if (array_key_exists('planned_at', $data)) {
                    $draft->planned_at = $data['planned_at'] === null ? null
                        : Carbon::createFromFormat('Y-m-d\TH:i', $data['planned_at'], Article::EDITORIAL_TIMEZONE)->utc();
                }
                if ($draft->exists) {
                    $draft->revision++;
                }
                $draft->save();
                $draft->terms()->sync($termIds);
                $draft->syncMedia();
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['slug' => 'Este slug já está em uso neste portal.']);
        }

        return redirect()->route('editorial.article', $article->id)->with('status', 'Rascunho salvo.');
    }

    private function termIds(Article $article, array $data): array
    {
        $existing = $article->exists
            ? $article->terms()->get(['editorial_terms.id', 'kind'])->groupBy('kind')
            : collect();
        $ids = [];
        foreach ([
            'category_id' => 'editorias',
            'location_id' => 'municipios',
            'author_ids' => 'autores',
            'tag_ids' => 'tags',
        ] as $field => $kind) {
            if (! array_key_exists($field, $data)) {
                array_push($ids, ...($existing->get($kind)?->pluck('id')->all() ?? []));

                continue;
            }
            $selected = (array) $data[$field];
            if ($selected === []) {
                continue;
            }

            $matching = EditorialTerm::where(['tenant_id' => $article->tenant_id, 'kind' => $kind])
                ->whereIn('id', $selected)->lockForUpdate()->pluck('id')->all();
            if (count($matching) !== count($selected)) {
                throw ValidationException::withMessages([$field => 'Selecione apenas opções cadastradas neste portal.']);
            }

            array_push($ids, ...$matching);
        }

        return $ids;
    }
}
