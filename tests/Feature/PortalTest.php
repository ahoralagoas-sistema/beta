<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Identity\EnsureTenantIdentity;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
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

    public function test_home_layout_is_versioned_scheduled_and_deduplicated(): void
    {
        config(['publisher.public_portal' => true]);
        $this->travelTo(Carbon::parse('2026-12-01 15:00:00', 'UTC'));
        $host = 'http://norte.example.test';
        $tenant = $this->portal('norte.example.test', 'Portal Norte');
        $this->article($tenant, 'Notícia fixada', 'fixada', 'published');
        $this->article($tenant, 'Notícia de última hora', 'ultima', 'published');
        $article = DB::table('articles')->where('slug', 'fixada')->value('id');
        $user = User::factory()->create();
        $this->artisan('publisher:member-create', ['host' => 'norte.example.test', 'email' => $user->email, 'role' => 'gestor'])->assertSuccessful();
        $this->actingAs($user)->withSession([EnsureTenantIdentity::SESSION_TENANT => $tenant])->withoutVite();

        $this->post($host.'/admin/home', ['blocks' => [
            ['type' => 'latest', 'title' => 'Últimas', 'limit' => 5],
            ['type' => 'pinned', 'title' => 'Seleção da redação', 'articles' => [$article], 'limit' => 5],
        ]])->assertRedirect();
        $layout = DB::table('home_layout_versions')->where('tenant_id', $tenant)->value('id');
        $this->get($host."/admin/home/{$layout}/previa")->assertOk()->assertSeeText('Seleção da redação');
        $this->get($host.'/')->assertDontSeeText('Seleção da redação');
        $this->post($host."/admin/home/{$layout}/ativar", ['scheduled_for' => '2026-12-01T12:10'])->assertRedirect();
        $this->artisan('publisher:apply-home-layouts')->assertSuccessful();
        $this->get($host.'/')->assertDontSeeText('Seleção da redação');

        $this->travel(11)->minutes();
        $this->artisan('publisher:apply-home-layouts')->assertSuccessful();
        $this->artisan('publisher:apply-home-layouts')->assertSuccessful();
        $body = $this->get($host.'/')->assertOk()->assertSeeText('Seleção da redação')->assertSeeText('Notícia de última hora');
        $this->assertSame(1, substr_count($body->getContent(), 'Notícia fixada'));
    }

    public function test_indexing_metadata_feeds_and_redirects_only_reference_public_content(): void
    {
        config(['publisher.public_portal' => true, 'publisher.allow_indexing' => true]);
        $host = 'http://norte.example.test';
        $tenant = $this->portal('norte.example.test', 'Portal Norte');
        $this->article($tenant, 'Cultura & lazer', 'cultura', 'published');
        $this->article($tenant, 'Rascunho não publicado', 'privado', 'draft');
        $user = User::factory()->create();
        $this->artisan('publisher:member-create', ['host' => 'norte.example.test', 'email' => $user->email, 'role' => 'gestor'])->assertSuccessful();
        $this->actingAs($user)->withSession([EnsureTenantIdentity::SESSION_TENANT => $tenant])->withoutVite();
        $this->postJson($host.'/admin/redirecionamentos', ['source' => '/antiga', 'destination' => '//example.test', 'code' => 301])->assertUnprocessable();
        $this->post($host.'/admin/redirecionamentos', ['source' => '/antiga', 'destination' => '/noticias/cultura', 'code' => 301])->assertRedirect();
        $this->get($host.'/antiga')->assertStatus(301)->assertRedirect('/noticias/cultura');
        $this->get($host.'/nao-encontrada')->assertNotFound()->assertSeeText('Página não encontrada');
        $this->get($host.'/noticias/cultura')->assertSee('<link rel="canonical" href="https://norte.example.test/noticias/cultura">', false)->assertSee('NewsArticle');
        $this->get($host.'/robots.txt')->assertSee('Sitemap: https://norte.example.test/sitemap.xml');
        foreach (['/sitemap.xml', '/sitemaps/artigos-1.xml', '/sitemap-noticias.xml', '/rss.xml'] as $path) {
            $response = $this->get($host.$path)->assertOk()->assertDontSee('/noticias/privado');
            $xml = simplexml_load_string($response->getContent());
            $this->assertNotFalse($xml);
        }
        $this->get($host.'/rss.xml')->assertSee('Cultura &amp; lazer', false);
    }

    public function test_audience_counts_reads_from_real_visits_and_expiring_breaking_news(): void
    {
        config(['publisher.public_portal' => true, 'publisher.count_reads' => true]);
        $host = 'http://norte.example.test';
        $tenant = $this->portal('norte.example.test', 'Portal Norte');
        $this->article($tenant, 'Manchete em destaque', 'destaque', 'published');
        $this->article($tenant, 'Outra notícia', 'outra', 'published');
        $article = DB::table('articles')->where('slug', 'destaque')->value('id');
        $other = DB::table('articles')->where('slug', 'outra')->value('id');

        $this->withoutVite()->get($host.'/noticias/destaque')->assertOk()->assertSee('https://wa.me/', false);
        $this->get($host.'/noticias/destaque')->assertOk();
        $this->get($host.'/noticias/outra', ['Sec-GPC' => '1'])->assertOk();
        $this->assertDatabaseHas('article_daily_reads', ['tenant_id' => $tenant, 'article_id' => $article, 'read_count' => 1]);
        $this->assertDatabaseMissing('article_daily_reads', ['article_id' => $other]);
        $this->withSession(['publisher_read.'.$tenant => []])->get($host.'/noticias/destaque')->assertOk();
        $this->assertDatabaseHas('article_daily_reads', ['tenant_id' => $tenant, 'article_id' => $article, 'read_count' => 2]);
        $this->get($host.'/mais-lidas')->assertOk()->assertSeeText('Manchete em destaque')->assertDontSeeText('Outra notícia');

        $user = User::factory()->create();
        $this->artisan('publisher:member-create', ['host' => 'norte.example.test', 'email' => $user->email, 'role' => 'gestor'])->assertSuccessful();
        $this->actingAs($user)->withSession([EnsureTenantIdentity::SESSION_TENANT => $tenant]);
        $this->post($host."/admin/artigos/{$article}/fluxo", ['action' => 'breaking_on', 'revision' => 0, 'hours' => 1])->assertRedirect();
        $this->get($host.'/')->assertSeeText('Última hora');
        $this->travel(61)->minutes();
        $this->get($host.'/')->assertDontSeeText('Última hora');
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
