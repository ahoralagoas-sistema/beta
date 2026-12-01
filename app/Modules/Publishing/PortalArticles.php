<?php

namespace App\Modules\Publishing;

use App\Modules\Editorial\Article;
use App\Modules\Tenancy\Tenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class PortalArticles
{
    public function published(Tenant $tenant): Builder
    {
        return Article::where(['tenant_id' => $tenant->id, 'status' => 'published'])->where('published_at', '<=', now());
    }

    public function cards(Builder $query): Builder
    {
        return $query->select(['articles.id', 'articles.title', 'articles.slug', 'articles.subtitle', 'articles.eyebrow', 'articles.published_at'])
            ->addSelect(['cover' => DB::table('article_media')->select('media_id')
                ->whereColumn('article_media.tenant_id', 'articles.tenant_id')
                ->whereColumn('article_media.article_id', 'articles.id')->orderBy('media_id')->limit(1)])
            ->latest('published_at')->orderByDesc('id');
    }

    public function sections(Tenant $tenant, HomeLayout $layout): array
    {
        $published = $this->published($tenant);
        $wanted = collect($layout->blocks)->where('type', 'pinned')->pluck('articles')->flatten()->unique();
        $pins = $this->cards((clone $published)->whereIn('articles.id', $wanted))->get()->keyBy('id');
        $used = collect();
        $sections = [];

        foreach ($layout->blocks as $block) {
            if ($block['type'] === 'pinned') {
                $items = collect($block['articles'])->filter(fn (int $id) => $pins->has($id) && ! $used->contains($id))
                    ->take($block['limit'])->map(fn (int $id) => $pins[$id]);
            } else {
                $query = (clone $published)->whereNotIn('articles.id', $used->merge($pins->keys()));
                if ($block['type'] === 'category') {
                    $query->whereIn('articles.id', DB::table('article_terms')
                        ->where(['tenant_id' => $tenant->id, 'editorial_term_id' => $block['category_id']])->select('article_id'));
                }
                $items = $this->cards($query)->limit($block['limit'])->get();
            }
            if ($items->isNotEmpty()) {
                $sections[] = ['title' => $block['title'], 'items' => $items];
                $used = $used->merge($items->pluck('id'));
            }
        }

        return $sections;
    }
}
