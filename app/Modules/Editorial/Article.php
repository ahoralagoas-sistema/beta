<?php

namespace App\Modules\Editorial;

use App\Modules\Media\Media;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable([
    'title', 'slug', 'subtitle', 'eyebrow', 'summary', 'body', 'sources', 'credits',
    'rights', 'seo_title', 'seo_description', 'custom_fields', 'planned_at', 'content',
])]
class Article extends Model
{
    public const EDITORIAL_TIMEZONE = 'America/Maceio';

    protected function casts(): array
    {
        return ['planned_at' => 'datetime', 'custom_fields' => 'array', 'content' => 'array', 'revision' => 'integer', 'publish_at' => 'datetime', 'published_at' => 'datetime', 'breaking_until' => 'datetime'];
    }

    public function terms(): BelongsToMany
    {
        return $this->belongsToMany(EditorialTerm::class, 'article_terms')
            ->withPivotValue('tenant_id', $this->tenant_id);
    }

    public function syncMedia(): void
    {
        $this->belongsToMany(Media::class, 'article_media')->withPivotValue('tenant_id', $this->tenant_id)
            ->sync(ArticleDocument::mediaIds($this->content ?? []));
    }
}
