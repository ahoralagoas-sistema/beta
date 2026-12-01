<?php

namespace App\Modules\AI;

use App\Modules\Tenancy\Tenant;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class AiPrompt
{
    public const TASKS = [
        'titles' => 'Títulos',
        'revision' => 'Revisão',
        'summary' => 'Resumo',
        'seo' => 'SEO',
        'tags' => 'Tags',
        'classification' => 'Classificação',
        'links' => 'Links',
        'story_ideas' => 'Pautas',
        'interviews' => 'Entrevistas',
        'captions' => 'Legendas',
    ];

    public static function forPortal(Tenant $tenant): Builder
    {
        return DB::table('ai_prompts')->where('tenant_id', $tenant->id);
    }

    public static function current(Tenant $tenant, string $task): ?object
    {
        return self::forPortal($tenant)->where('task', $task)->latest('version')->first();
    }
}
