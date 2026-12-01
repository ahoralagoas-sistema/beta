<?php

namespace App\Modules\Publishing;

use App\Modules\Tenancy\Tenant;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use XMLWriter;

class PortalFeedController
{
    private const SITEMAP = 'http://www.sitemaps.org/schemas/sitemap/0.9';

    private const PAGE_SIZE = 500;

    public function __construct(private readonly PortalArticles $articles, private readonly PortalSeo $seo) {}

    public function robots(Request $request): Response
    {
        $tenant = config('publisher.public_portal') && config('publisher.allow_indexing') ? Tenant::forHost($request->getHost()) : null;
        $text = $tenant === null
            ? "User-agent: *\nDisallow: /\n"
            : "User-agent: *\nDisallow: /admin/\nDisallow: /admin\nDisallow: /busca\nSitemap: ".$this->seo->url($tenant, '/sitemap.xml')."\n";

        return response($text)->header('Content-Type', 'text/plain; charset=UTF-8');
    }

    public function index(Request $request): Response
    {
        $tenant = $request->attributes->get(Tenant::class);
        $total = $this->articles->published($tenant)->count();

        return $this->xml('sitemapindex', self::SITEMAP, function (XMLWriter $xml) use ($tenant, $total): void {
            $paths = ['/sitemaps/site.xml', '/sitemap-noticias.xml'];
            $pages = min(24999, (int) ceil($total / self::PAGE_SIZE));
            for ($page = 1; $page <= $pages; $page++) {
                $paths[] = "/sitemaps/artigos-{$page}.xml";
                $paths[] = $page === 1 ? '/sitemap-imagens.xml' : "/sitemaps/imagens-{$page}.xml";
            }
            foreach ($paths as $path) {
                $xml->startElement('sitemap');
                $xml->writeElement('loc', $this->seo->url($tenant, $path));
                $xml->endElement();
            }
        });
    }

    public function site(Request $request): Response
    {
        $tenant = $request->attributes->get(Tenant::class);

        return $this->xml('urlset', self::SITEMAP, function (XMLWriter $xml) use ($tenant): void {
            foreach (['/', '/noticias'] as $path) {
                $this->entry($xml, $this->seo->url($tenant, $path));
            }

            $pages = DB::table('pages')->where(['tenant_id' => $tenant->id, 'published' => true])->limit(10000)->pluck('slug');
            foreach ($pages as $slug) {
                $this->entry($xml, $this->seo->url($tenant, '/paginas/'.$slug));
            }

            $terms = DB::table('editorial_terms')->where('tenant_id', $tenant->id)->whereIn('kind', array_keys(PortalNavigation::GROUPS))
                ->whereIn('id', DB::table('article_terms')->where('tenant_id', $tenant->id)->whereIn('article_id', $this->articles->published($tenant)->select('id'))->select('editorial_term_id'))
                ->limit(10000)->get(['kind', 'slug']);
            foreach ($terms as $term) {
                $this->entry($xml, $this->seo->url($tenant, '/'.$term->kind.'/'.$term->slug));
            }
        });
    }

    public function articles(Request $request, int $page): Response
    {
        $tenant = $request->attributes->get(Tenant::class);
        $rows = $this->articles->published($tenant)->orderBy('id')->forPage($page, self::PAGE_SIZE)->get(['slug', 'published_at', 'updated_at']);
        abort_if($rows->isEmpty(), 404);

        return $this->xml('urlset', self::SITEMAP, function (XMLWriter $xml) use ($tenant, $rows): void {
            foreach ($rows as $article) {
                $this->entry($xml, $this->seo->url($tenant, '/noticias/'.$article->slug), ($article->updated_at ?? $article->published_at)->toAtomString());
            }
        });
    }

    public function news(Request $request): Response
    {
        $tenant = $request->attributes->get(Tenant::class);
        $rows = $this->articles->published($tenant)->where('published_at', '>=', now()->subDays(2))
            ->latest('published_at')->orderByDesc('id')->limit(1000)->get(['slug', 'title', 'published_at']);

        return $this->xml('urlset', self::SITEMAP, function (XMLWriter $xml) use ($tenant, $rows): void {
            $xml->writeAttribute('xmlns:news', 'http://www.google.com/schemas/sitemap-news/0.9');
            foreach ($rows as $article) {
                $xml->startElement('url');
                $xml->writeElement('loc', $this->seo->url($tenant, '/noticias/'.$article->slug));
                $xml->startElement('news:news');
                $xml->startElement('news:publication');
                $xml->writeElement('news:name', $this->cleanText($tenant->name));
                $xml->writeElement('news:language', 'pt');
                $xml->endElement();
                $xml->writeElement('news:publication_date', $article->published_at->toAtomString());
                $xml->writeElement('news:title', $this->cleanText($article->title));
                $xml->endElement();
                $xml->endElement();
            }
        });
    }

    public function images(Request $request, int $page = 1): Response
    {
        $tenant = $request->attributes->get(Tenant::class);
        $rows = $this->articles->published($tenant)->orderBy('id')->forPage($page, self::PAGE_SIZE)->get(['id', 'slug']);
        $images = DB::table('article_media')->where('tenant_id', $tenant->id)
            ->whereIn('article_id', $rows->pluck('id'))->orderBy('media_id')->get(['article_id', 'media_id'])->groupBy('article_id');

        return $this->xml('urlset', self::SITEMAP, function (XMLWriter $xml) use ($tenant, $rows, $images): void {
            $xml->writeAttribute('xmlns:image', 'http://www.google.com/schemas/sitemap-image/1.1');
            foreach ($rows as $article) {
                if (! $images->has($article->id)) {
                    continue;
                }
                $xml->startElement('url');
                $xml->writeElement('loc', $this->seo->url($tenant, '/noticias/'.$article->slug));
                foreach ($images[$article->id] as $image) {
                    $xml->startElement('image:image');
                    $xml->writeElement('image:loc', $this->seo->url($tenant, "/imagens/{$image->media_id}/l/webp"));
                    $xml->endElement();
                }
                $xml->endElement();
            }
        });
    }

    public function rss(Request $request): Response
    {
        $tenant = $request->attributes->get(Tenant::class);
        $rows = $this->articles->published($tenant)->latest('published_at')->orderByDesc('id')->limit(30)
            ->get(['slug', 'title', 'summary', 'subtitle', 'published_at']);

        return $this->xml('rss', null, function (XMLWriter $xml) use ($tenant, $rows): void {
            $xml->writeAttribute('version', '2.0');
            $xml->startElement('channel');
            $xml->writeElement('title', $this->cleanText($tenant->name));
            $xml->writeElement('link', $this->seo->url($tenant));
            $xml->writeElement('description', $this->cleanText($tenant->tagline ?? 'Últimas notícias de '.$tenant->name));
            $xml->writeElement('language', 'pt-BR');
            foreach ($rows as $article) {
                $url = $this->seo->url($tenant, '/noticias/'.$article->slug);
                $xml->startElement('item');
                $xml->writeElement('title', $this->cleanText($article->title));
                $xml->writeElement('link', $url);
                $xml->writeElement('guid', $url);
                $xml->writeElement('pubDate', $article->published_at->toRssString());
                $xml->writeElement('description', $this->cleanText($article->summary ?? $article->subtitle ?? ''));
                $xml->endElement();
            }
            $xml->endElement();
        }, 'application/rss+xml');
    }

    private function cleanText(string $text): string
    {
        return preg_replace('/[^\x{9}\x{a}\x{d}\x{20}-\x{d7ff}\x{e000}-\x{fffd}\x{10000}-\x{10ffff}]/u', '', $text) ?? '';
    }

    private function entry(XMLWriter $xml, string $url, ?string $date = null): void
    {
        $xml->startElement('url');
        $xml->writeElement('loc', $url);
        if ($date !== null) {
            $xml->writeElement('lastmod', $date);
        }
        $xml->endElement();
    }

    private function xml(string $root, ?string $namespace, callable $write, string $type = 'application/xml'): Response
    {
        $xml = new XMLWriter;
        $xml->openMemory();
        $xml->startDocument('1.0', 'UTF-8');
        $xml->startElement($root);
        if ($namespace !== null) {
            $xml->writeAttribute('xmlns', $namespace);
        }
        $write($xml);
        $xml->endElement();
        $xml->endDocument();

        return response($xml->outputMemory())->header('Content-Type', $type.'; charset=UTF-8');
    }
}
