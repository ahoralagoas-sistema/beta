<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Identity\EnsureTenantIdentity;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
        $this->assertDatabaseMissing('articles', ['id' => $articleId]);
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
