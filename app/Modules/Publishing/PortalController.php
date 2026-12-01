<?php

namespace App\Modules\Publishing;

use App\Modules\Editorial\Article;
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
    public function __construct(private readonly PortalNavigation $navigation) {}

    public function home(Tenant $tenant): View
    {
        return view('portal.listing', $this->layout($tenant) + [
            'title' => 'Últimas notícias',
            'items' => $this->listing($this->articles($tenant)),
            'lead' => true,
        ]);
    }

    public function article(Request $request, string $slug): View
    {
        $tenant = $request->attributes->get(Tenant::class);
        $article = $this->articles($tenant)->where('slug', $slug)->firstOrFail();
        $content = $article->content === null ? null
            : (new ArticlePreview)->forTenant($tenant->id, $article->content, public: true)->render($article->content);
        $metadata = $article->terms()->whereIn('kind', array_keys(PortalNavigation::GROUPS))
            ->orderBy('name')->get(['editorial_terms.name', 'editorial_terms.kind', 'editorial_terms.slug'])->toBase()->groupBy('kind');
        $corrections = DB::table('article_transitions')
            ->where(['tenant_id' => $tenant->id, 'article_id' => $article->id, 'event' => 'corrected'])
            ->orderByDesc('id')->limit(15)->get(['note', 'created_at']);

        return view('portal.article', $this->layout($tenant) + compact('article', 'content', 'metadata', 'corrections') + [
            'title' => $article->title,
        ]);
    }

    public function taxonomy(Request $request, string $kind, string $slug): View
    {
        $tenant = $request->attributes->get(Tenant::class);
        $term = EditorialTerm::where(['tenant_id' => $tenant->id, 'kind' => $kind, 'slug' => $slug])->firstOrFail();
        $articles = $this->articles($tenant)->whereIn('articles.id', DB::table('article_terms')
            ->where(['tenant_id' => $tenant->id, 'editorial_term_id' => $term->id])->select('article_id'));

        return view('portal.listing', $this->layout($tenant) + [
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
        $articles = $this->articles($tenant)->where(function (Builder $query) use ($q): void {
            $search = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $q).'%';
            $query->whereRaw("title LIKE ? ESCAPE '!'", [$search])
                ->orWhereRaw("subtitle LIKE ? ESCAPE '!'", [$search])
                ->orWhereRaw("summary LIKE ? ESCAPE '!'", [$search]);
        });

        return view('portal.listing', $this->layout($tenant) + [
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

        return view('portal.page', $this->layout($tenant) + ['title' => $page->title, 'body' => $page->body]);
    }

    public function media(Request $request, int $asset, string $size, string $format): BinaryFileResponse
    {
        $tenant = $request->attributes->get(Tenant::class);
        $used = DB::table('article_media')->where(['tenant_id' => $tenant->id, 'media_id' => $asset])
            ->whereIn('article_id', $this->articles($tenant)->select('articles.id'))->exists();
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

    private function articles(Tenant $tenant): Builder
    {
        return Article::where(['tenant_id' => $tenant->id, 'status' => 'published'])->where('published_at', '<=', now());
    }

    private function listing(Builder $articles): LengthAwarePaginator
    {
        return $articles->select(['articles.id', 'articles.title', 'articles.slug', 'articles.subtitle', 'articles.eyebrow', 'articles.published_at'])
            ->addSelect(['cover' => DB::table('article_media')->select('media_id')
                ->whereColumn('article_media.tenant_id', 'articles.tenant_id')
                ->whereColumn('article_media.article_id', 'articles.id')->orderBy('media_id')->limit(1)])
            ->latest('published_at')->orderByDesc('id')->paginate(15);
    }

    private function layout(Tenant $tenant): array
    {
        return ['tenant' => $tenant, 'menu' => $this->navigation->links($tenant)];
    }
}
