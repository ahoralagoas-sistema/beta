<?php

namespace App\Console\Commands;

use App\Modules\Editorial\Article;
use App\Modules\Editorial\ArticleWorkflow;
use App\Modules\Tenancy\Tenant;
use Illuminate\Console\Command;

class PublishDueArticles extends Command
{
    protected $signature = 'publisher:publish-due';

    protected $description = 'Publica artigos aprovados cujo horário de agendamento já chegou';

    public function handle(ArticleWorkflow $workflow): int
    {
        $due = Article::query()->where('status', 'scheduled')->where('publish_at', '<=', now())
            ->whereIn('tenant_id', Tenant::query()->where('active', true)->select('id'))
            ->orderBy('publish_at')->orderBy('id')->limit(1000)->get(['id', 'tenant_id']);

        foreach ($due as $article) {
            $workflow->publishDue($article->id, $article->tenant_id);
        }

        return self::SUCCESS;
    }
}
