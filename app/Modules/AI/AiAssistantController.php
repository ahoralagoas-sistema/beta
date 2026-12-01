<?php

namespace App\Modules\AI;

use App\Modules\Editorial\Article;
use App\Modules\Editorial\ArticlePreview;
use App\Modules\Editorial\ArticleVersion;
use App\Modules\Tenancy\Tenant;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AiAssistantController
{
    private const APPLY_FIELDS = [
        'titles' => ['title' => ['label' => 'Título', 'max' => 180]],
        'summary' => ['summary' => ['label' => 'Resumo', 'max' => 2000]],
        'seo' => [
            'seo_title' => ['label' => 'Título SEO', 'max' => 160],
            'seo_description' => ['label' => 'Descrição SEO', 'max' => 320],
        ],
    ];

    public function index(Request $request, int $article): Response
    {
        $tenant = $request->attributes->get(Tenant::class);
        $draft = $this->draft($tenant, $article);
        $activeTasks = AiPrompt::forPortal($tenant)->distinct()->pluck('task')->all();

        return Inertia::render('Editorial/AiAssistant', [
            'portal' => $tenant->name,
            'canManage' => Gate::allows('update', $tenant),
            'article' => ['id' => $draft->id, 'title' => $draft->title, 'revision' => $draft->revision],
            'tasks' => AiPrompt::TASKS,
            'availableTasks' => array_intersect_key(AiPrompt::TASKS, array_flip($activeTasks)),
            'providers' => AiProvider::forPortal($tenant)->where('enabled', true)->whereNotNull('secret')->orderBy('engine')
                ->get(['engine', 'model'])->map(fn (AiProvider $provider) => [
                    'engine' => $provider->engine->value, 'label' => $provider->engine->label(), 'model' => $provider->model,
                ]),
            'suggestions' => $this->suggestions($tenant, $draft)->join('ai_usage', 'ai_usage.id', '=', 'ai_suggestions.usage_id')
                ->orderByDesc('ai_suggestions.id')->paginate(10, [
                    'ai_suggestions.id', 'ai_suggestions.task', 'ai_suggestions.created_at', 'ai_suggestions.state',
                    'source_revision', 'baseline', 'suggestion', 'review_text', 'applied_field', 'ai_usage.model',
                ])->through(function ($item) {
                    $item->baseline = json_decode($item->baseline, true, flags: JSON_THROW_ON_ERROR);
                    $item->created_at = Carbon::parse($item->created_at)->timezone(Article::EDITORIAL_TIMEZONE)->format('d/m/Y H:i');
                    $item->fields = self::APPLY_FIELDS[$item->task] ?? [];

                    return $item;
                }),
            'status' => $request->session()->get('status'),
        ]);
    }

    public function generate(Request $request, int $article, AiExecution $execution): RedirectResponse
    {
        $tenant = $request->attributes->get(Tenant::class);
        $draft = $this->draft($tenant, $article);
        $data = $request->validate([
            'task' => ['required', Rule::in(array_keys(AiPrompt::TASKS))],
            'engine' => ['required', Rule::enum(AiEngine::class)],
        ]);
        $context = $this->context($draft);
        $completion = $execution->run($tenant, $request->user(), AiEngine::from($data['engine']), $data['task'], $context);
        $this->draft($tenant, $article);
        $fields = array_keys(self::APPLY_FIELDS[$data['task']] ?? []);
        $baseline = $fields === [] ? ['reference' => $context] : $draft->only($fields);

        $this->suggestions($tenant, $draft)->insert([
            'tenant_id' => $tenant->id, 'article_id' => $draft->id, 'usage_id' => $completion['usage_id'],
            'task' => $data['task'], 'source_revision' => $draft->revision, 'suggestion' => $completion['text'],
            'baseline' => json_encode($baseline, JSON_THROW_ON_ERROR), 'created_at' => now(),
        ]);

        return redirect()->route('editorial.ai', $draft->id)->with('status', 'Sugestão gerada. Revise o texto antes de usá-lo.');
    }

    public function review(Request $request, int $article, int $suggestion): RedirectResponse
    {
        $tenant = $request->attributes->get(Tenant::class);
        $data = $request->validate([
            'decision' => ['required', Rule::in(['apply', 'approve', 'reject'])],
            'field' => ['required_if:decision,apply', 'nullable', 'string', 'max:24'],
            'review_text' => ['required_if:decision,apply,approve', 'nullable', 'string', 'max:48000'],
        ]);

        DB::transaction(function () use ($request, $tenant, $article, $suggestion, $data): void {
            $draft = $this->draft($tenant, $article, lock: true);
            $query = $this->suggestions($tenant, $draft)->where('ai_suggestions.id', $suggestion);
            $item = (clone $query)->lockForUpdate()->first();
            abort_if($item === null, 404);
            if ($item->state !== 'pending') {
                throw ValidationException::withMessages(['decision' => 'Esta sugestão já foi revisada.']);
            }

            $decision = $data['decision'];
            $field = $decision === 'apply' ? $data['field'] : null;
            $text = $decision !== 'reject' ? $data['review_text'] : null;
            if ($decision === 'apply') {
                $this->apply($draft, $item, $field, $text);
            }
            $state = match ($decision) {
                'apply' => 'applied',
                'approve' => 'approved',
                'reject' => 'rejected',
            };

            $query->update([
                'state' => $state, 'applied_field' => $field, 'review_text' => $text,
                'reviewed_at' => now(), 'reviewed_by' => $request->user()->id,
            ]);
            DB::table('audit_logs')->insert([
                'tenant_id' => $tenant->id, 'user_id' => $request->user()->id,
                'event' => 'ai.suggestion_'.$state, 'created_at' => now(),
            ]);
        });

        return back()->with('status', match ($data['decision']) {
            'apply' => 'Sugestão revisada e aplicada ao rascunho.',
            'approve' => 'Sugestão aprovada para uso manual.',
            'reject' => 'Sugestão descartada.',
        });
    }

    private function apply(Article $draft, object $item, string $field, string $text): void
    {
        if ($draft->revision !== (int) $item->source_revision) {
            throw ValidationException::withMessages(['decision' => 'O rascunho mudou depois da geração. Revise manualmente na versão atual.']);
        }
        $limits = self::APPLY_FIELDS[$item->task][$field] ?? null;
        if ($limits === null || mb_strlen($text) > $limits['max']) {
            throw ValidationException::withMessages(['review_text' => 'Escolha um campo compatível e respeite o tamanho máximo.']);
        }

        ArticleVersion::capture($draft);
        $draft->forceFill([$field => $text, 'revision' => $draft->revision + 1])->save();
    }

    private function draft(Tenant $tenant, int $id, bool $lock = false): Article
    {
        $article = Article::where(['tenant_id' => $tenant->id, 'status' => 'draft'])
            ->when($lock, fn ($query) => $query->lockForUpdate())->findOrFail($id);
        Gate::authorize('update', [$article, $tenant]);

        return $article;
    }

    private function suggestions(Tenant $tenant, Article $article): Builder
    {
        return DB::table('ai_suggestions')->where(['ai_suggestions.tenant_id' => $tenant->id, 'ai_suggestions.article_id' => $article->id]);
    }

    private function context(Article $article): string
    {
        $body = $article->body ?? '';
        if ($article->content !== null) {
            $html = (new ArticlePreview)->forTenant($article->tenant_id, $article->content)->render($article->content);
            $html = preg_replace('#</(p|h[2-6]|li|tr|figcaption)>#', "\n", $html) ?? $html;
            $body = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }
        $sections = ['Título' => $article->title, 'Linha fina' => $article->subtitle, 'Resumo' => $article->summary,
            'Fontes' => mb_substr($article->sources ?? '', 0, 2000), 'Texto' => mb_substr($body, 0, 11000)];

        return collect($sections)->filter(fn ($value) => is_string($value) && trim($value) !== '')
            ->map(fn ($value, $label) => $label.":\n".$value)->implode("\n\n");
    }
}
