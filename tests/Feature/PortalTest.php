<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Identity\EnsureTenantIdentity;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_portal_only_renders_published_articles_in_its_own_host(): void
    {
        $north = $this->portal('norte.example.test', 'Portal Norte');
        $south = $this->portal('sul.example.test', 'Portal Sul');
        $this->article($north, 'Visível só no Norte', 'norte', 'published');
        $this->article($north, 'Rascunho confidencial', 'privada', 'draft');
        $this->article($south, 'Matéria do Sul', 'sul', 'published');
        $term = DB::table('editorial_terms')->insertGetId(['tenant_id' => $north, 'name' => 'Cultura', 'slug' => 'cultura', 'kind' => 'editorias']);
        DB::table('article_terms')->insert([
            'tenant_id' => $north, 'article_id' => DB::table('articles')->where('slug', 'norte')->value('id'),
            'editorial_term_id' => $term,
        ]);
        $this->withoutVite();
        $this->get('http://norte.example.test/noticias/norte')->assertNotFound();

        config(['publisher.public_portal' => true]);
        $this->get('http://norte.example.test/')->assertOk()
            ->assertSeeText('Portal Norte')->assertSeeText('Visível só no Norte')->assertDontSeeText('Rascunho confidencial')->assertDontSeeText('Matéria do Sul');
        $this->get('http://norte.example.test/noticias/norte')->assertOk()->assertSeeText('Texto editorial de teste')->assertSee('/editorias/cultura', false);
        $this->get('http://norte.example.test/noticias/privada')->assertNotFound();
        $this->get('http://sul.example.test/noticias/norte')->assertNotFound();
        $this->get('http://norte.example.test/editorias/cultura')->assertOk()->assertSeeText('Visível só no Norte');
        $this->get('http://norte.example.test/busca?q=Visível')->assertOk()->assertSeeText('Visível só no Norte');
    }

    public function test_institutional_pages_and_menus_are_managed_by_the_portal(): void
    {
        config(['publisher.public_portal' => true]);
        $tenant = $this->portal('norte.example.test', 'Portal Norte');
        $user = User::factory()->create();
        $this->artisan('publisher:member-create', ['host' => 'norte.example.test', 'email' => $user->email, 'role' => 'gestor'])->assertSuccessful();
        $this->actingAs($user)->withSession([EnsureTenantIdentity::SESSION_TENANT => $tenant]);
        $url = 'http://norte.example.test/admin/site';
        $this->post($url.'/paginas', ['title' => 'Expediente', 'slug' => 'expediente', 'body' => 'Contato editorial', 'published' => true])->assertRedirect();
        $page = DB::table('pages')->where('tenant_id', $tenant)->value('id');
        $this->patch($url.'/menu', ['links' => [['label' => 'Expediente', 'kind' => 'page', 'target' => $page]]])->assertRedirect();
        $this->withoutVite()->get('http://norte.example.test/paginas/expediente')->assertOk()->assertSeeText('Contato editorial');
        $this->get('http://norte.example.test/')->assertOk()->assertSee('/paginas/expediente', false);
    }

    private function portal(string $host, string $name): int
    {
        $this->artisan('publisher:tenant-create', ['name' => $name, 'host' => $host])->assertSuccessful();

        return DB::table('domains')->where('host', $host)->value('tenant_id');
    }

    private function article(int $tenant, string $title, string $slug, string $status): void
    {
        DB::table('articles')->insert([
            'tenant_id' => $tenant, 'title' => $title, 'slug' => $slug, 'status' => $status,
            'body' => 'Texto editorial de teste', 'published_at' => $status === 'published' ? now() : null,
        ]);
    }
}
