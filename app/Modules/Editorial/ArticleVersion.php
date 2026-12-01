<?php

namespace App\Modules\Editorial;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class ArticleVersion extends Model
{
    public static function capture(Article $article): void
    {
        $version = new self;
        $version->forceFill([
            'tenant_id' => $article->tenant_id,
            'article_id' => $article->id,
            'revision' => $article->revision,
            'snapshot' => self::snapshot($article),
            'created_at' => now(),
        ])->save();
    }

    public static function snapshot(Article $article): array
    {
        return [
            ...$article->only($article->getFillable()),
            'planned_at' => $article->planned_at?->format('Y-m-d H:i:s'),
            'term_ids' => DB::table('article_terms')
                ->where(['tenant_id' => $article->tenant_id, 'article_id' => $article->id])
                ->orderBy('editorial_term_id')->pluck('editorial_term_id')->all(),
        ];
    }

    public $timestamps = false;

    protected function casts(): array
    {
        return ['snapshot' => 'array', 'created_at' => 'datetime'];
    }
}
