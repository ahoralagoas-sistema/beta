<?php

namespace App\Modules\Publishing;

use App\Modules\Editorial\Article;
use App\Modules\Tenancy\Tenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PortalAudience
{
    public function record(Request $request, Article $article): void
    {
        if (! config('publisher.count_reads') || ! $request->isMethod('GET') ||
            $request->header('Sec-GPC') === '1' || $request->header('DNT') === '1' ||
            str_contains((string) $request->header('Sec-Purpose'), 'prefetch') ||
            $request->header('Purpose') === 'prefetch') {
            return;
        }

        $day = now(Article::EDITORIAL_TIMEZONE)->toDateString();
        $key = 'publisher_read.'.$article->tenant_id;
        $seen = $request->session()->get($key, []);
        $ids = ($seen['day'] ?? null) === $day ? $seen['ids'] : [];
        if (in_array($article->id, $ids, true) || count($ids) >= 200) {
            return;
        }

        DB::table('article_daily_reads')->upsert(
            ['tenant_id' => $article->tenant_id, 'article_id' => $article->id, 'day' => $day, 'read_count' => 1],
            ['tenant_id', 'article_id', 'day'],
            ['read_count' => DB::raw('read_count + 1')],
        );
        $request->session()->put($key, ['day' => $day, 'ids' => [...$ids, $article->id]]);
    }

    public function popular(Tenant $tenant, Builder $articles): Builder
    {
        $today = now(Article::EDITORIAL_TIMEZONE);
        $counts = DB::table('article_daily_reads')->where('tenant_id', $tenant->id)
            ->whereBetween('day', [$today->copy()->subDays(6)->toDateString(), $today->toDateString()])
            ->groupBy('article_id')->selectRaw('article_id, SUM(read_count) AS total_reads');

        return $articles->joinSub($counts, 'reading_counts', 'reading_counts.article_id', '=', 'articles.id')
            ->orderByDesc('reading_counts.total_reads');
    }
}
