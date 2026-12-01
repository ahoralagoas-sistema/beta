<?php

namespace App\Modules\Editorial;

use App\Modules\Tenancy\Tenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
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
        $articles = $this->articles($request)->when(! $manager, fn (Builder $query) => $query->where('created_by', $request->user()->id));

        return Inertia::render('Editorial/Index', [
            'portal' => $tenant->name,
            'canManage' => $manager,
            'articles' => $articles->orderByDesc('id')->paginate(25, ['id', 'title', 'slug', 'status']),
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

    public function show(Request $request, int $article): Response
    {
        return $this->form($request, $this->find($request, $article));
    }

    public function update(Request $request, int $article): RedirectResponse
    {
        return $this->persist($request, $this->find($request, $article));
    }

    public function destroy(Request $request, int $article): RedirectResponse
    {
        $draft = $this->find($request, $article);

        DB::transaction(function () use ($request, $draft): void {
            $this->articles($request)->lockForUpdate()->findOrFail($draft->id)->delete();
        });

        return redirect()->route('editorial.articles')->with('status', 'Rascunho excluído.');
    }

    private function find(Request $request, int $id): Article
    {
        $article = $this->articles($request)->findOrFail($id);
        abort_unless($article->created_by === $request->user()->id || $this->isManager($request), 403);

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

        try {
            DB::transaction(function () use ($request, $article, $data): void {
                $draft = $article->exists ? $this->articles($request)->lockForUpdate()->findOrFail($article->id) : $article;
                $termIds = $this->termIds($draft, $data);
                $draft->fill(Arr::except($data, ['category_id', 'location_id', 'author_ids', 'tag_ids', 'planned_at']));
                if (array_key_exists('planned_at', $data)) {
                    $draft->planned_at = $data['planned_at'] === null ? null
                        : Carbon::createFromFormat('Y-m-d\TH:i', $data['planned_at'], Article::EDITORIAL_TIMEZONE)->utc();
                }
                $draft->save();
                $draft->terms()->sync($termIds);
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
