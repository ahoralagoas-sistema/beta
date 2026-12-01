<?php

namespace App\Modules\Publishing;

use App\Modules\Editorial\Article;
use App\Modules\Tenancy\Tenant;
use Illuminate\Http\Request;

class PortalSeo
{
    private array $origins = [];

    public function __construct(private readonly Request $request) {}

    public function url(Tenant $tenant, string $path = '/'): string
    {
        return ($this->origins[$tenant->id] ??= $this->origin($tenant)).$path;
    }

    private function origin(Tenant $tenant): string
    {
        $domain = $tenant->domains()->orderBy('id')->value('host');
        $scheme = app()->environment('local') ? $this->request->getScheme() : 'https';
        $port = app()->environment('local') && ! in_array($this->request->getPort(), [80, 443], true)
            ? ':'.$this->request->getPort() : '';

        return $scheme.'://'.$domain.$port;
    }

    public function listing(Tenant $tenant, string $path, string $title, bool $noIndex = false): array
    {
        return [
            'canonical' => $this->url($tenant, $path),
            'seoTitle' => $title,
            'description' => $tenant->tagline,
            'kind' => 'website',
            'indexable' => config('publisher.allow_indexing') && ! $noIndex,
        ];
    }

    public function article(Tenant $tenant, Article $article, array $authors, ?int $cover, array $breadcrumbs): array
    {
        $seo = $this->listing($tenant, '/noticias/'.$article->slug, $article->seo_title ?: $article->title);
        $seo['description'] = $article->seo_description ?: ($article->summary ?: $article->subtitle);
        $seo['kind'] = 'article';
        $seo['image'] = $cover ? $this->url($tenant, "/imagens/{$cover}/l/webp") : null;
        $seo['schema'] = [
            '@context' => 'https://schema.org',
            '@graph' => [
                array_filter([
                    '@type' => 'NewsArticle',
                    'headline' => $article->title,
                    'mainEntityOfPage' => $seo['canonical'],
                    'datePublished' => $article->published_at->toAtomString(),
                    'dateModified' => $article->updated_at?->toAtomString() ?? $article->published_at->toAtomString(),
                    'description' => $seo['description'],
                    'image' => $seo['image'],
                    'author' => array_map(fn ($author) => ['@type' => 'Person', 'name' => $author->name, 'url' => $this->url($tenant, '/autores/'.$author->slug)], $authors),
                    'publisher' => ['@type' => 'Organization', 'name' => $tenant->name, 'url' => $this->url($tenant)],
                ]),
                [
                    '@type' => 'BreadcrumbList',
                    'itemListElement' => collect($breadcrumbs)->values()->map(fn (array $crumb, int $index) => [
                        '@type' => 'ListItem', 'position' => $index + 1, 'name' => $crumb['label'], 'item' => $this->url($tenant, $crumb['path']),
                    ])->all(),
                ],
            ],
        ];

        return $seo;
    }
}
