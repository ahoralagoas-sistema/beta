<?php

namespace App\Modules\Editorial;

use App\Modules\Tenancy\Tenant;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class EditorialActivityController
{
    public function index(Request $request, int $article): Response
    {
        $draft = $this->draft($request, $article);

        return Inertia::render('Editorial/Activity', $this->context($request, $draft) + [
            'versions' => ArticleVersion::where(['tenant_id' => $draft->tenant_id, 'article_id' => $draft->id])
                ->orderByDesc('revision')->paginate(20, ['id', 'revision', 'created_at'], 'versions_page')
                ->through(fn (ArticleVersion $version) => [
                    'id' => $version->id,
                    'revision' => $version->revision,
                    'created_at' => $version->created_at->timezone(Article::EDITORIAL_TIMEZONE)->format('d/m/Y H:i'),
                ])->withQueryString(),
            'comments' => DB::table('editorial_comments')
                ->leftJoin('users', 'users.id', '=', 'editorial_comments.user_id')
                ->where(['editorial_comments.tenant_id' => $draft->tenant_id, 'article_id' => $draft->id])
                ->orderByDesc('editorial_comments.id')
                ->paginate(20, ['editorial_comments.id', 'text', 'users.name as author', 'editorial_comments.created_at'], 'comments_page')
                ->through(function ($comment) {
                    $comment->created_at = Carbon::parse($comment->created_at)->timezone(Article::EDITORIAL_TIMEZONE)->format('d/m/Y H:i');

                    return $comment;
                })->withQueryString(),
        ]);
    }

    public function comment(Request $request, int $article): RedirectResponse
    {
        $draft = $this->draft($request, $article);
        $input = $request->validate(['text' => ['required', 'string', 'max:2000']], [
            'text.required' => 'Escreva um comentário.',
            'text.max' => 'O comentário deve ter no máximo 2.000 caracteres.',
        ]);

        DB::transaction(function () use ($draft, $request, $input): void {
            $this->draft($request, $draft->id, lock: true);
            DB::table('editorial_comments')->insert([
                'tenant_id' => $draft->tenant_id, 'article_id' => $draft->id,
                'user_id' => $request->user()->id, 'text' => $input['text'], 'created_at' => now(),
            ]);
        });

        return redirect()->route('editorial.history', $article)->with('status', 'Comentário registrado.');
    }

    public function compare(Request $request, int $article, int $version): Response
    {
        $draft = $this->draft($request, $article);
        $saved = $this->version($draft, $version);
        $snapshot = $saved->snapshot;
        $current = ArticleVersion::snapshot($draft);
        $pastHtml = $snapshot['content'] === null ? null : (new ArticlePreview)->forTenant($draft->tenant_id, $snapshot['content'])->render($snapshot['content']);
        $currentHtml = $current['content'] === null ? null : (new ArticlePreview)->forTenant($draft->tenant_id, $current['content'])->render($current['content']);

        return Inertia::render('Editorial/Compare', $this->context($request, $draft) + [
            'versionId' => $saved->id,
            'pastRevision' => $saved->revision,
            'revision' => $draft->revision,
            'past' => Arr::except($snapshot, 'content'),
            'current' => Arr::except($current, 'content'),
            'pastText' => $pastHtml === null ? $snapshot['body'] : $this->plainText($pastHtml),
            'currentText' => $currentHtml === null ? $current['body'] : $this->plainText($currentHtml),
            'contentChanged' => $snapshot['content'] !== $current['content'] || $snapshot['body'] !== $current['body'],
        ]);
    }

    public function restore(Request $request, int $article, int $version): RedirectResponse
    {
        $input = $request->validate(['revision' => ['required', 'integer', 'min:0']]);

        DB::transaction(function () use ($request, $article, $version, $input): void {
            $draft = $this->draft($request, $article, lock: true);
            Gate::authorize('update', [$draft, $request->attributes->get(Tenant::class)]);
            if ($draft->revision !== (int) $input['revision']) {
                throw ValidationException::withMessages(['revision' => 'O rascunho mudou. Reabra a comparação antes de restaurar.']);
            }
            $snapshot = $this->version($draft, $version)->snapshot;
            $termIds = EditorialTerm::where('tenant_id', $draft->tenant_id)->whereIn('id', $snapshot['term_ids'])
                ->lockForUpdate()->pluck('id')->all();
            if (count($termIds) !== count($snapshot['term_ids'])) {
                throw ValidationException::withMessages(['revision' => 'Esta versão usa uma classificação que foi excluída.']);
            }

            if ($snapshot['content'] !== null) {
                try {
                    $snapshot['content'] = (new ArticleDocument($request->getHost(), $draft->tenant_id))->validate($snapshot['content']);
                } catch (ValidationException) {
                    throw ValidationException::withMessages(['revision' => 'Esta versão contém um bloco que já não é autorizado.']);
                }
            }
            ArticleVersion::capture($draft);

            try {
                $draft->fill(Arr::except($snapshot, 'term_ids'))->save();
            } catch (UniqueConstraintViolationException) {
                throw ValidationException::withMessages(['revision' => 'Outro artigo deste portal usa o slug da versão.']);
            }
            $draft->increment('revision');
            $draft->terms()->sync($termIds);
            $draft->syncMedia();
        });

        return redirect()->route('editorial.article', $article)->with('status', 'Versão restaurada.');
    }

    private function draft(Request $request, int $id, bool $lock = false): Article
    {
        $tenant = $request->attributes->get(Tenant::class);
        $draft = Article::where('tenant_id', $tenant->id)->where('status', '<>', 'trashed')
            ->when($lock, fn ($query) => $query->lockForUpdate())->findOrFail($id);
        Gate::authorize('view', [$draft, $tenant]);

        return $draft;
    }

    private function version(Article $draft, int $version): ArticleVersion
    {
        return ArticleVersion::where(['tenant_id' => $draft->tenant_id, 'article_id' => $draft->id])->findOrFail($version);
    }

    private function context(Request $request, Article $draft): array
    {
        $tenant = $request->attributes->get(Tenant::class);

        return [
            'portal' => $tenant->name,
            'canManage' => $request->user()->hasTenantPermission($tenant, 'portal.manage'),
            'articleId' => $draft->id,
            'title' => $draft->title,
            'status' => $request->session()->get('status'),
            'editable' => $draft->status === 'draft',
        ];
    }

    private function plainText(string $html): string
    {
        $html = preg_replace('/<\/(p|li|h[2-6]|tr|aside|figcaption)>/u', "\n", $html) ?? $html;

        return trim(html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }
}
