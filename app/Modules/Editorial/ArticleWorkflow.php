<?php

namespace App\Modules\Editorial;

use App\Models\User;
use App\Modules\Tenancy\Tenant;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ArticleWorkflow
{
    public const STATUSES = [
        'draft' => 'Rascunho',
        'in_review' => 'Em revisão',
        'approved' => 'Aprovado',
        'scheduled' => 'Agendado',
        'published' => 'Publicado',
        'archived' => 'Arquivado',
        'trashed' => 'Na lixeira',
    ];

    public const ACTIONS = [
        'submit' => 'Enviar para revisão',
        'changes' => 'Solicitar alterações',
        'approve' => 'Aprovar artigo',
        'schedule' => 'Agendar publicação',
        'publish' => 'Publicar agora',
        'unschedule' => 'Cancelar agendamento',
        'archive' => 'Arquivar',
        'trash' => 'Mover para a lixeira',
        'restore' => 'Restaurar como rascunho',
        'correct' => 'Registrar correção',
        'breaking_on' => 'Destacar como última hora',
        'breaking_off' => 'Retirar destaque de última hora',
    ];

    public const EVENTS = [
        'submitted' => 'Enviado para revisão',
        'changes_requested' => 'Alterações solicitadas',
        'approved' => 'Aprovado',
        'scheduled' => 'Agendado',
        'published' => 'Publicado',
        'unscheduled' => 'Agendamento cancelado',
        'archived' => 'Arquivado',
        'trashed' => 'Movido para a lixeira',
        'restored' => 'Restaurado como rascunho',
        'corrected' => 'Corrigido',
        'breaking_started' => 'Destaque de última hora iniciado',
        'breaking_ended' => 'Destaque de última hora retirado',
    ];

    private const TRANSITIONS = [
        'draft' => ['submit' => ['in_review', 'submitted'], 'trash' => ['trashed', 'trashed']],
        'in_review' => ['changes' => ['draft', 'changes_requested'], 'approve' => ['approved', 'approved']],
        'approved' => ['schedule' => ['scheduled', 'scheduled'], 'publish' => ['published', 'published'], 'changes' => ['draft', 'changes_requested']],
        'scheduled' => ['unschedule' => ['approved', 'unscheduled']],
        'published' => ['archive' => ['archived', 'archived'], 'correct' => ['published', 'corrected'], 'breaking_on' => ['published', 'breaking_started'], 'breaking_off' => ['published', 'breaking_ended']],
        'archived' => ['trash' => ['trashed', 'trashed'], 'restore' => ['draft', 'restored']],
        'trashed' => ['restore' => ['draft', 'restored']],
    ];

    public function available(Article $article, bool $manager): array
    {
        $actions = array_keys(self::TRANSITIONS[$article->status] ?? []);

        if ($article->breaking_until === null || $article->breaking_until->isPast()) {
            $actions = array_values(array_diff($actions, ['breaking_off']));
        }

        return $manager ? $actions : array_values(array_intersect($actions, ['submit', 'trash', 'restore']));
    }

    public function apply(Article $article, Tenant $tenant, User $actor, array $input, bool $manager): void
    {
        $action = $input['action'];
        abort_if(! $manager && ! in_array($action, ['submit', 'trash', 'restore'], true), 403);
        if (! in_array($action, $this->available($article, $manager), true) ||
            (isset($input['revision']) && $article->revision !== (int) $input['revision'])) {
            throw ValidationException::withMessages(['action' => 'O estado do artigo mudou. Reabra a página antes de prosseguir.']);
        }

        if ($action === 'submit' && ! $this->hasContent($article)) {
            throw ValidationException::withMessages(['action' => 'Inclua conteúdo no artigo antes de enviar para revisão.']);
        }

        [$status, $event] = self::TRANSITIONS[$article->status][$action];
        if ($action === 'schedule') {
            $date = Carbon::createFromFormat('Y-m-d\TH:i', $input['publish_at'], Article::EDITORIAL_TIMEZONE)->utc();
            if ($date->lessThanOrEqualTo(now())) {
                throw ValidationException::withMessages(['publish_at' => 'Informe uma data e hora futuras.']);
            }
            $article->publish_at = $date;
        }
        if ($action === 'correct') {
            ArticleVersion::capture($article);
            $article->title = $input['title'];
        }

        if ($action === 'breaking_on') {
            $article->breaking_until = now()->addHours((int) $input['hours']);
        }
        if ($action === 'breaking_off' || $status !== 'published') {
            $article->breaking_until = null;
        }

        $this->saveTransition($article, $tenant, $status, $event, $actor->id, $input['note'] ?? null);
    }

    public function publishDue(int $id, int $tenantId): void
    {
        DB::transaction(function () use ($id, $tenantId): void {
            $tenant = Tenant::query()->where('active', true)->lockForUpdate()->find($tenantId);
            if ($tenant === null) {
                return;
            }
            $article = Article::query()->where('tenant_id', $tenant->id)
                ->where('status', 'scheduled')->where('publish_at', '<=', now())->lockForUpdate()->find($id);
            if ($article !== null) {
                $this->saveTransition($article, $tenant, 'published', 'published', null, null);
            }
        }, attempts: 3);
    }

    private function hasContent(Article $article): bool
    {
        if ($article->content === null) {
            return trim((string) $article->body) !== '';
        }
        $html = (new ArticlePreview)->forTenant($article->tenant_id, $article->content)->render($article->content);

        return trim(html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8')) !== '' || str_contains($html, '<img ');
    }

    private function saveTransition(Article $article, Tenant $tenant, string $status, string $event, ?int $actor, ?string $note): void
    {
        $article->status = $status;
        $article->revision++;
        if ($status !== 'scheduled') {
            $article->publish_at = null;
        }
        if ($event === 'published') {
            $article->published_at = now();
        }
        $article->save();
        $time = now();
        DB::table('article_transitions')->insert([
            'tenant_id' => $tenant->id, 'article_id' => $article->id, 'user_id' => $actor,
            'event' => $event, 'status' => $status, 'note' => $note, 'created_at' => $time,
        ]);
        DB::table('audit_logs')->insert([
            'tenant_id' => $tenant->id, 'user_id' => $actor, 'event' => 'editorial.'.$event, 'created_at' => $time,
        ]);

        $recipients = User::tenantPermissionQuery($tenant, $event === 'submitted' ? 'portal.manage' : 'portal.access')
            ->when($event !== 'submitted', fn ($query) => $query->where('memberships.user_id', $article->created_by))
            ->when($actor !== null, fn ($query) => $query->where('memberships.user_id', '<>', $actor))
            ->distinct()->pluck('memberships.user_id');
        foreach ($recipients->chunk(200) as $chunk) {
            DB::table('editorial_notifications')->insert($chunk->map(fn (int $id) => [
                'tenant_id' => $tenant->id, 'article_id' => $article->id, 'user_id' => $id,
                'event' => $event, 'created_at' => $time,
            ])->all());
        }
    }
}
