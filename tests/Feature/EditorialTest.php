<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Identity\EnsureTenantIdentity;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class EditorialTest extends TestCase
{
    use RefreshDatabase;

    private const NORTH = 'http://norte.example.test';

    private const SOUTH = 'http://sul.example.test';

    public function test_drafts_and_taxonomies_use_the_authenticated_portal(): void
    {
        $north = $this->signIn(self::NORTH, 'gestor');
        $this->post(self::NORTH.'/admin/classificacao/editorias', ['name' => 'Política', 'slug' => 'politica'])->assertRedirect();
        $category = DB::table('editorial_terms')->where('tenant_id', $north)->value('id');

        $south = $this->signIn(self::SOUTH, 'gestor');
        $this->postJson(self::SOUTH.'/admin/artigos', ['title' => 'Matéria', 'slug' => 'materia', 'category_id' => $category])->assertUnprocessable();
        $this->post(self::SOUTH.'/admin/artigos', [
            'title' => 'Matéria', 'slug' => 'materia', 'tenant_id' => $north,
            'planned_at' => '2026-12-02T09:30', 'custom_fields' => [['key' => 'Edição', 'value' => 'Matinal']],
        ])->assertRedirect();
        $article = DB::table('articles')->where('tenant_id', $south)->first();
        $this->assertSame('2026-12-02 12:30:00', $article->planned_at);
        $this->assertSame('draft', $article->status);

        $this->signIn(self::NORTH, 'gestor');
        $this->get(self::NORTH."/admin/artigos/{$article->id}")->assertNotFound();
        $this->post(self::NORTH.'/admin/artigos', ['title' => 'Outra matéria', 'slug' => 'materia', 'category_id' => $category])->assertRedirect();
        $this->postJson(self::NORTH.'/admin/artigos', ['title' => 'Duplicada', 'slug' => 'materia'])->assertUnprocessable();
        $this->deleteJson(self::NORTH."/admin/classificacao/editorias/{$category}")->assertUnprocessable();
        $this->assertDatabaseHas('editorial_terms', ['id' => $category, 'tenant_id' => $north]);
    }

    public function test_members_edit_their_own_drafts_but_cannot_edit_taxonomy(): void
    {
        $tenant = $this->signIn(self::NORTH, 'membro');
        $this->postJson(self::NORTH.'/admin/classificacao/tags', ['name' => 'Cultura'])->assertForbidden();
        $this->post(self::NORTH.'/admin/artigos', ['title' => 'Rascunho', 'slug' => 'rascunho'])->assertRedirect();
        $articleId = DB::table('articles')->where('tenant_id', $tenant)->value('id');
        $this->patch(self::NORTH."/admin/artigos/{$articleId}", ['title' => 'Título corrigido', 'slug' => 'rascunho'])->assertRedirect();

        $this->signIn(self::NORTH, 'membro');
        $this->get(self::NORTH."/admin/artigos/{$articleId}")->assertForbidden();
        $this->withoutVite()->get(self::NORTH.'/admin/artigos')->assertInertia(fn (Assert $page) => $page
            ->component('Editorial/Index')->has('articles.data', 0)
        );
        $this->signIn(self::NORTH, 'gestor');
        $this->delete(self::NORTH."/admin/artigos/{$articleId}")->assertRedirect('/admin/artigos');
        $this->assertDatabaseHas('articles', ['id' => $articleId, 'status' => 'trashed']);
    }

    public function test_autosave_validates_blocks_and_prevents_stale_overwrites(): void
    {
        $tenant = $this->signIn(self::NORTH, 'gestor');
        $this->post(self::NORTH.'/admin/artigos', ['title' => 'Prévia editorial', 'slug' => 'previa-editorial'])->assertRedirect();
        $id = DB::table('articles')->where('tenant_id', $tenant)->value('id');
        $url = self::NORTH."/admin/artigos/{$id}";
        $text = ['type' => 'text', 'text' => '<img src=x onerror=alert(1)>'];
        $content = ['type' => 'doc', 'content' => [['type' => 'paragraph', 'content' => [$text]]]];
        $invalid = $content;
        $invalid['content'][0]['content'][0]['marks'] = [['type' => 'link', 'attrs' => ['href' => 'javascript:void(0)']]];
        $this->patchJson($url.'/conteudo', ['content' => $invalid, 'revision' => 0])->assertUnprocessable();
        $this->patchJson($url.'/conteudo', ['content' => $content, 'revision' => 0])->assertOk()->assertJson(['revision' => 1]);
        $this->patchJson($url.'/conteudo', ['content' => $content, 'revision' => 0])->assertConflict();
        $this->get($url.'/previa')->assertOk()->assertSeeText('<img src=x onerror=alert(1)>')->assertDontSee('<img src=x', false);
        $this->signIn(self::SOUTH, 'gestor');
        $this->get(self::SOUTH."/admin/artigos/{$id}/previa")->assertNotFound();
    }

    public function test_preview_renders_only_sanitized_media_and_advertising(): void
    {
        $tenant = $this->signIn(self::NORTH, 'gestor');
        config(['publisher.media_hosts' => 'media.example.test']);
        $this->post(self::NORTH.'/admin/artigos', ['title' => 'Mídia editorial', 'slug' => 'midia-editorial'])->assertRedirect();
        $id = DB::table('articles')->where('tenant_id', $tenant)->value('id');
        $url = self::NORTH."/admin/artigos/{$id}";
        $document = [
            'type' => 'doc',
            'content' => [
                ['type' => 'publisherBlock', 'attrs' => ['kind' => 'image', 'url' => 'https://unlisted.example.test/imagem.png', 'caption' => 'Retrato editorial']],
                ['type' => 'publisherBlock', 'attrs' => ['kind' => 'video', 'url' => 'M7lc1UVf-VE', 'caption' => 'Vídeo da matéria']],
                ['type' => 'publisherBlock', 'attrs' => ['kind' => 'pdf', 'url' => 'https://media.example.test/arquivo.pdf']],
                ['type' => 'publisherBlock', 'attrs' => ['kind' => 'sponsor', 'url' => 'https://media.example.test/anuncio', 'caption' => 'Conteúdo patrocinado']],
                ['type' => 'publisherBlock', 'attrs' => ['kind' => 'box', 'caption' => 'Informação complementar']],
            ],
        ];

        $this->patchJson($url.'/conteudo', ['content' => $document, 'revision' => 0])->assertUnprocessable();
        $document['content'][0]['attrs']['url'] = 'https://media.example.test/imagem.png';
        $this->patchJson($url.'/conteudo', ['content' => $document, 'revision' => 0])->assertOk();

        $this->get($url.'/previa')
            ->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertSee('https://www.youtube-nocookie.com/embed/M7lc1UVf-VE')
            ->assertSee('https://media.example.test/arquivo.pdf')
            ->assertSee('https://media.example.test/imagem.png')
            ->assertSeeText('Informação complementar')
            ->assertSeeText('Publicidade');
    }

    public function test_history_restores_a_revision_and_keeps_internal_comments_scoped(): void
    {
        $tenant = $this->signIn(self::NORTH, 'gestor');
        $this->post(self::NORTH.'/admin/artigos', ['title' => 'Primeiro título', 'slug' => 'historico'])->assertRedirect();
        $id = DB::table('articles')->where('tenant_id', $tenant)->value('id');
        $url = self::NORTH."/admin/artigos/{$id}";
        $this->patch($url, ['title' => 'Segundo título', 'slug' => 'historico', 'revision' => 0])->assertRedirect();
        $this->post($url.'/comentarios', ['text' => 'Confirme a fonte antes de publicar.'])->assertRedirect();
        $version = DB::table('article_versions')->where(['tenant_id' => $tenant, 'article_id' => $id])->value('id');
        $this->withoutVite()->get($url."/historico/{$version}")->assertInertia(fn (Assert $page) => $page
            ->component('Editorial/Compare')->where('past.title', 'Primeiro título')->where('current.title', 'Segundo título')
        );
        $this->post($url."/historico/{$version}/restaurar", ['revision' => 1])->assertRedirect($url);
        $this->assertDatabaseHas('articles', ['id' => $id, 'title' => 'Primeiro título', 'revision' => 2]);
        $this->assertDatabaseCount('article_versions', 2);
        $this->assertDatabaseHas('editorial_comments', ['article_id' => $id, 'text' => 'Confirme a fonte antes de publicar.']);
        $this->signIn(self::SOUTH, 'gestor');
        $this->get(self::SOUTH."/admin/artigos/{$id}/historico")->assertNotFound();
    }

    public function test_assignments_and_calendar_are_authored_and_scoped_to_the_portal(): void
    {
        $tenant = $this->signIn(self::NORTH, 'membro');
        $memberId = DB::table('memberships')->where('tenant_id', $tenant)->value('user_id');
        $this->postJson(self::NORTH.'/admin/pautas', ['title' => 'Apurar pauta'])->assertForbidden();
        $this->signIn(self::NORTH, 'gestor');
        $this->post(self::NORTH.'/admin/pautas', ['title' => 'Apurar pauta', 'assignee_id' => $memberId, 'due_at' => '2026-12-05T10:00'])
            ->assertRedirect('/admin/pautas');
        $this->assertDatabaseHas('editorial_tasks', ['tenant_id' => $tenant, 'assignee_id' => $memberId, 'due_at' => '2026-12-05 13:00:00']);
        $this->withoutVite()->get(self::NORTH.'/admin/calendario?month=2026-12')->assertInertia(fn (Assert $page) => $page
            ->component('Editorial/Calendar')->where('events.0.title', 'Apurar pauta')
        );
        $this->signIn(self::SOUTH, 'gestor');
        $this->postJson(self::SOUTH.'/admin/pautas', ['title' => 'Tentar vínculo cruzado', 'assignee_id' => $memberId])->assertUnprocessable();
    }

    public function test_review_approval_and_scheduled_publication_are_idempotent(): void
    {
        $this->travelTo(Carbon::parse('2026-12-01 15:00:00', 'UTC'));
        $tenant = $this->signIn(self::NORTH, 'membro');
        $this->post(self::NORTH.'/admin/artigos', ['title' => 'Notícia', 'slug' => 'noticia', 'body' => 'Conteúdo apto à revisão.'])->assertRedirect();
        $id = DB::table('articles')->where('tenant_id', $tenant)->value('id');
        $url = self::NORTH."/admin/artigos/{$id}/fluxo";
        $this->postJson($url, ['action' => 'approve', 'revision' => 0])->assertForbidden();
        $this->post($url, ['action' => 'submit', 'revision' => 0])->assertRedirect();
        $this->assertDatabaseHas('articles', ['id' => $id, 'status' => 'in_review']);

        $this->signIn(self::NORTH, 'gestor');
        $this->post($url, ['action' => 'approve', 'revision' => 1])->assertRedirect();
        $this->post($url, ['action' => 'schedule', 'revision' => 2, 'publish_at' => '2026-12-01T12:10'])->assertRedirect();
        $this->artisan('publisher:publish-due')->assertSuccessful();
        $this->assertDatabaseHas('articles', ['id' => $id, 'status' => 'scheduled']);
        $this->travel(11)->minutes();
        $this->artisan('publisher:publish-due')->assertSuccessful();
        $this->artisan('publisher:publish-due')->assertSuccessful();
        $this->assertDatabaseHas('articles', ['id' => $id, 'status' => 'published']);
        $this->assertSame(1, DB::table('audit_logs')->where('event', 'editorial.published')->count());
        $this->assertSame(1, DB::table('editorial_notifications')->where('event', 'published')->count());
    }

    private function signIn(string $url, string $role): int
    {
        $host = parse_url($url, PHP_URL_HOST);
        if (! DB::table('domains')->where('host', $host)->exists()) {
            $this->artisan('publisher:tenant-create', ['name' => $host, 'host' => $host])->assertSuccessful();
        }
        $tenant = DB::table('domains')->where('host', $host)->value('tenant_id');
        $user = User::factory()->create();
        $this->artisan('publisher:member-create', ['host' => $host, 'email' => $user->email, 'role' => $role])->assertSuccessful();
        $this->actingAs($user)->withSession([EnsureTenantIdentity::SESSION_TENANT => $tenant]);

        return $tenant;
    }
}
