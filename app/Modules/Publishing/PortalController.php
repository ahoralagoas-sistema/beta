<?php

namespace App\Modules\Publishing;

use App\Modules\Editorial\ArticlePreview;
use App\Modules\Editorial\EditorialTerm;
use App\Modules\Media\Media;
use App\Modules\Tenancy\Tenant;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PortalController
{
    public function __construct(private readonly PortalNavigation $navigation, private readonly PortalArticles $articles, private readonly PortalSeo $seo, private readonly PortalAudience $audience) {}

    public function home(Tenant $tenant, ?HomeLayout $layout = null, bool $preview = false): View
    {
        $layout ??= $tenant->home_layout_id === null ? null : HomeLayout::forPortal($tenant)->find($tenant->home_layout_id);
        $blocks = $layout === null ? [] : $this->articles->sections($tenant, $layout);
        $breaking = $this->articles->published($tenant)->where('breaking_until', '>', now())
            ->latest('breaking_until')->orderByDesc('id')->first(['id', 'slug', 'title']);
        if ($blocks === []) {
            return view('portal.listing', $this->layout($tenant, '/', 'Últimas notícias', $preview) + [
                'title' => 'Últimas notícias',
                'items' => $this->listing($this->articles->published($tenant)),
                'lead' => true, 'preview' => $preview, 'breaking' => $breaking,
            ]);
        }

        return view('portal.home', $this->layout($tenant, '/', 'Início', $preview) + ['title' => 'Início', 'blocks' => $blocks, 'preview' => $preview, 'breaking' => $breaking]);
    }

    public function news(Request $request): View
    {
        $tenant = $request->attributes->get(Tenant::class);

        return view('portal.listing', $this->layout($tenant, '/noticias', 'Últimas notícias') + [
            'title' => 'Últimas notícias', 'items' => $this->listing($this->articles->published($tenant)), 'lead' => true,
        ]);
    }

    public function popular(Request $request): View
    {
        abort_unless(config('publisher.count_reads'), 404);
        $tenant = $request->attributes->get(Tenant::class);

        return view('portal.listing', $this->layout($tenant, '/mais-lidas', 'Mais lidas', true) + [
            'title' => 'Mais lidas nos últimos 7 dias',
            'items' => $this->listing($this->audience->popular($tenant, $this->articles->published($tenant))),
            'emptyMessage' => 'Ainda não há leituras registradas neste período.',
            'lead' => false,
        ]);
    }

    public function article(Request $request, string $slug): View
    {
        $tenant = $request->attributes->get(Tenant::class);
        $article = $this->articles->published($tenant)->where('slug', $slug)->firstOrFail();
        $content = $article->content === null ? null
            : (new ArticlePreview)->forTenant($tenant->id, $article->content, public: true)->render($article->content);
        $metadata = $article->terms()->whereIn('kind', array_keys(PortalNavigation::GROUPS))
            ->orderBy('name')->get(['editorial_terms.name', 'editorial_terms.kind', 'editorial_terms.slug'])->toBase()->groupBy('kind');
        $corrections = DB::table('article_transitions')
            ->where(['tenant_id' => $tenant->id, 'article_id' => $article->id, 'event' => 'corrected'])
            ->orderByDesc('id')->limit(15)->get(['note', 'created_at']);

        $breadcrumbs = [['label' => 'Início', 'path' => '/']];
        $category = $metadata->get('editorias')?->first();
        if ($category !== null) {
            $breadcrumbs[] = ['label' => $category->name, 'path' => '/editorias/'.$category->slug];
        }
        $breadcrumbs[] = ['label' => $article->title, 'path' => '/noticias/'.$article->slug];
        $cover = DB::table('article_media')->where(['tenant_id' => $tenant->id, 'article_id' => $article->id])
            ->orderBy('media_id')->value('media_id');
        $terms = DB::table('article_terms')->where(['tenant_id' => $tenant->id, 'article_id' => $article->id])->pluck('editorial_term_id');
        $related = $terms->isEmpty() ? collect() : $this->articles->cards($this->articles->published($tenant)
            ->where('id', '<>', $article->id)->whereIn('id', DB::table('article_terms')->where('tenant_id', $tenant->id)
            ->whereIn('editorial_term_id', $terms)->select('article_id')))->limit(3)->get();
        $this->audience->record($request, $article);
        $layout = $this->layout($tenant, '/noticias/'.$article->slug, $article->title);
        $layout['seo'] = $this->seo->article($tenant, $article, $metadata->get('autores')?->all() ?? [], $cover, $breadcrumbs);

        return view('portal.article', $layout + compact('article', 'content', 'metadata', 'corrections', 'breadcrumbs', 'related') + [
            'title' => $article->title,
        ]);
    }

    public function taxonomy(Request $request, string $kind, string $slug): View
    {
        $tenant = $request->attributes->get(Tenant::class);
        $term = EditorialTerm::where(['tenant_id' => $tenant->id, 'kind' => $kind, 'slug' => $slug])->firstOrFail();
        $articles = $this->articles->published($tenant)->whereIn('articles.id', DB::table('article_terms')
            ->where(['tenant_id' => $tenant->id, 'editorial_term_id' => $term->id])->select('article_id'));

        return view('portal.listing', $this->layout($tenant, '/'.$kind.'/'.$slug, $term->name) + [
            'title' => $term->name, 'items' => $this->listing($articles), 'lead' => false,
            'section' => PortalNavigation::GROUPS[$kind]['name'],
        ]);
    }

    public function search(Request $request): View
    {
        $tenant = $request->attributes->get(Tenant::class);
        $raw = $request->query('q', '');
        abort_unless(is_string($raw) && mb_strlen($raw) <= 120, 422);
        $q = trim($raw);
        $articles = $this->articles->published($tenant)->where(function (Builder $query) use ($q): void {
            $search = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $q).'%';
            $query->whereRaw("title LIKE ? ESCAPE '!'", [$search])
                ->orWhereRaw("subtitle LIKE ? ESCAPE '!'", [$search])
                ->orWhereRaw("summary LIKE ? ESCAPE '!'", [$search]);
        });

        return view('portal.listing', $this->layout($tenant, '/busca', 'Busca', true) + [
            'title' => $q === '' ? 'Busca' : 'Busca por “'.$q.'”',
            'items' => $q === '' ? null : $this->listing($articles)->appends(['q' => $q]),
            'lead' => false, 'q' => $q,
        ]);
    }

    public function page(Request $request, string $slug): View
    {
        $tenant = $request->attributes->get(Tenant::class);
        $page = DB::table('pages')->where(['tenant_id' => $tenant->id, 'slug' => $slug, 'published' => true])->first();
        abort_if($page === null, 404);

        return view('portal.page', $this->layout($tenant, '/paginas/'.$page->slug, $page->title) + ['title' => $page->title, 'body' => $page->body]);
    }

    public function media(Request $request, int $asset, string $size, string $format): BinaryFileResponse
    {
        $tenant = $request->attributes->get(Tenant::class);
        $used = DB::table('article_media')->where(['tenant_id' => $tenant->id, 'media_id' => $asset])
            ->whereIn('article_id', $this->articles->published($tenant)->select('articles.id'))->exists();
        abort_unless($used, 404);
        $image = Media::where('tenant_id', $tenant->id)->findOrFail($asset);
        $path = $image->variants[$size][$format] ?? null;
        abort_if($path === null || ! Storage::disk('local')->exists($path), 404);

        return response()->file(Storage::disk('local')->path($path), [
            'Content-Type' => 'image/'.$format,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'no-cache',
        ]);
    }

    private function listing(Builder $articles): LengthAwarePaginator
    {
        return $this->articles->cards($articles)->paginate(15);
    }

    private function layout(Tenant $tenant, string $path, string $title, bool $noIndex = false): array
    {
        $page = filter_var(request()->query('page'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 2]]);
        if ($page !== false && ! $noIndex && ! str_starts_with($path, '/noticias/') && ! str_starts_with($path, '/paginas/')) {
            $path .= '?page='.$page;
        }

        return [
            'tenant' => $tenant,
            'menu' => $this->navigation->links($tenant),
            'seo' => $this->seo->listing($tenant, $path, $title, $noIndex),
        ];
    }
}
