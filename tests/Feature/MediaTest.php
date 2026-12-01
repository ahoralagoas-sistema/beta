<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Identity\EnsureTenantIdentity;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MediaTest extends TestCase
{
    use RefreshDatabase;

    public function test_upload_deduplicates_by_tenant_and_serves_only_generated_variants(): void
    {
        Storage::fake('local');
        $portal = 'norte.example.test';
        $tenant = $this->signIn($portal);
        $asset = UploadedFile::fake()->image('imagem.png', 160, 120);
        $url = "http://{$portal}/admin/midia";
        $this->post($url, ['files' => [$asset, $asset], 'alt' => 'Imagem de teste', 'credit' => 'Equipe', 'license' => 'Autorizada'])
            ->assertRedirect('/admin/midia');
        $this->assertDatabaseCount('media', 1);
        $this->postJson($url, ['files' => [UploadedFile::fake()->create('falsa.png', 5, 'image/png')], 'alt' => 'Inválida', 'credit' => 'Equipe', 'license' => 'Autorizada'])->assertUnprocessable();
        $id = DB::table('media')->where('tenant_id', $tenant)->value('id');
        $this->get($url."/{$id}/arquivo/l/webp")->assertOk()->assertHeader('Content-Type', 'image/webp');
        $this->get($url."/{$id}/arquivo/original/png")->assertNotFound();

        $this->patch($url."/{$id}/recorte", ['x' => 0, 'y' => 0, 'width' => 50, 'height' => 100])->assertRedirect('/admin/midia');
        $item = DB::table('media')->find($id);
        $variant = json_decode($item->variants, true, flags: JSON_THROW_ON_ERROR)['l']['webp'];
        $data = Storage::disk('local')->get($variant);
        $size = getimagesizefromstring($data);
        $this->assertSame([80, 120], [$size[0], $size[1]]);
        $this->get($url."/{$id}/arquivo/l/webp")->assertOk();

        $this->post("http://{$portal}/admin/artigos", ['title' => 'Matéria com imagem', 'slug' => 'imagem'])->assertRedirect();
        $article = DB::table('articles')->where('tenant_id', $tenant)->value('id');
        $document = ['type' => 'doc', 'content' => [['type' => 'publisherBlock', 'attrs' => ['kind' => 'media', 'id' => $id]]]];
        $this->patchJson("http://{$portal}/admin/artigos/{$article}/conteudo", ['content' => $document, 'revision' => 0])->assertOk();
        $this->assertDatabaseHas('article_media', ['article_id' => $article, 'media_id' => $id, 'tenant_id' => $tenant]);
        $this->get("http://{$portal}/admin/artigos/{$article}/previa")->assertOk()->assertSee("{$id}/arquivo/s/webp");

        $south = $this->signIn('sul.example.test');
        $this->post('http://sul.example.test/admin/artigos', ['title' => 'Matéria sem vínculo', 'slug' => 'imagem'])->assertRedirect();
        $otherArticle = DB::table('articles')->where('tenant_id', $south)->value('id');
        $this->patchJson("http://sul.example.test/admin/artigos/{$otherArticle}/conteudo", ['content' => $document, 'revision' => 0])->assertUnprocessable();
        $this->get("http://sul.example.test/admin/midia/{$id}/arquivo/l/webp")->assertNotFound();
        $this->post('http://sul.example.test/admin/midia', ['files' => [$asset], 'alt' => 'Mesmo arquivo', 'credit' => 'Equipe', 'license' => 'Autorizada'])->assertRedirect();
        $this->assertDatabaseCount('media', 2);
    }

    private function signIn(string $host): int
    {
        $this->artisan('publisher:tenant-create', ['name' => $host, 'host' => $host])->assertSuccessful();
        $tenant = DB::table('domains')->where('host', $host)->value('tenant_id');
        $user = User::factory()->create();
        $this->artisan('publisher:member-create', ['host' => $host, 'email' => $user->email, 'role' => 'gestor'])->assertSuccessful();
        $this->actingAs($user)->withSession([EnsureTenantIdentity::SESSION_TENANT => $tenant]);

        return $tenant;
    }
}
