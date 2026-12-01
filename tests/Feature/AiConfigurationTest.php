<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Identity\EnsureTenantIdentity;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as OutboundRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class AiConfigurationTest extends TestCase
{
    use RefreshDatabase;

    public function test_managers_configure_encrypted_providers_and_versioned_prompts(): void
    {
        $tenant = $this->signIn('norte.test');
        $url = 'http://norte.test/admin/ia';
        $values = ['model' => 'gpt-test', 'enabled' => true, 'daily_limit' => 10, 'output_limit' => 256];
        $this->patchJson($url.'/provedores/openai', $values)->assertUnprocessable();
        $this->patch($url.'/provedores/openai', $values + ['api_key' => 'fixture-api-key'])->assertRedirect();
        $this->patch($url.'/provedores/openai', array_replace($values, ['daily_limit' => 12]))->assertRedirect();
        $item = DB::table('ai_providers')->where('tenant_id', $tenant)->first();
        $this->assertNotSame('fixture-api-key', $item->secret);
        $this->assertSame('fixture-api-key', decrypt($item->secret, false));

        $this->post($url.'/prompts', ['task' => 'titles', 'instruction' => 'Versão inicial.'])->assertRedirect();
        $this->post($url.'/prompts', ['task' => 'titles', 'instruction' => 'Use apenas os fatos fornecidos.'])->assertRedirect();
        $this->assertDatabaseHas('ai_prompts', ['tenant_id' => $tenant, 'version' => 2, 'task' => 'titles']);
        $this->withoutVite()->get($url)->assertOk()->assertDontSee('fixture-api-key')->assertInertia(
            fn (AssertableInertia $page) => $page->component('Admin/Ai')->where('providers.0.hasKey', true)
                ->where('prompts.0.instruction', 'Use apenas os fatos fornecidos.')
        );
        $this->signIn('sul.test', 'membro');
        $this->get('http://sul.test/admin/ia')->assertForbidden();
    }

    public function test_test_request_uses_the_configured_provider_and_respects_tenant_and_daily_limit(): void
    {
        $north = $this->signIn('norte.test');
        $url = 'http://norte.test/admin/ia/provedores';
        $this->patch($url.'/openrouter', [
            'model' => 'vendor/model', 'enabled' => true, 'api_key' => 'fixture-router-key', 'daily_limit' => 1, 'output_limit' => 128,
        ])->assertRedirect();
        Http::preventStrayRequests();
        Http::fake(['https://openrouter.ai/api/v1/chat/completions' => Http::response([
            'choices' => [['message' => ['content' => 'Conexão ativa.']]],
            'usage' => ['prompt_tokens' => 12, 'completion_tokens' => 4, 'cost' => 0.000025],
        ])]);
        $this->post($url.'/openrouter/testar')->assertRedirect()->assertSessionHas('aiReply', 'Conexão ativa.');
        Http::assertSent(fn (OutboundRequest $request) => $request->hasHeader('Authorization', 'Bearer fixture-router-key')
            && $request['model'] === 'vendor/model' && $request['max_tokens'] <= 128);
        $this->assertDatabaseHas('ai_usage', [
            'tenant_id' => $north, 'state' => 'succeeded', 'input_tokens' => 12, 'output_tokens' => 4,
        ]);
        $this->postJson($url.'/openrouter/testar')->assertUnprocessable();
        $this->signIn('sul.test');
        $this->post('http://sul.test/admin/ia/provedores/openrouter/testar')->assertNotFound();
        Http::assertSentCount(1);
    }

    public function test_adapters_send_expected_api_shapes_and_do_not_follow_redirects(): void
    {
        $this->signIn('norte.test');
        $url = 'http://norte.test/admin/ia/provedores';
        $requests = [
            'openai' => ['https://api.openai.com/v1/responses', 'Authorization', 'Bearer fixture-key'],
            'anthropic' => ['https://api.anthropic.com/v1/messages', 'x-api-key', 'fixture-key'],
            'gemini' => ['https://generativelanguage.googleapis.com/v1beta/models/test-model:generateContent', 'x-goog-api-key', 'fixture-key'],
        ];
        Http::preventStrayRequests();
        Http::fake([
            $requests['openai'][0] => Http::response([
                'output' => [['type' => 'message', 'content' => [['type' => 'output_text', 'text' => 'OpenAI respondeu.']]]],
                'usage' => ['input_tokens' => 10, 'output_tokens' => 5],
            ]),
            $requests['anthropic'][0] => Http::response([
                'content' => [['type' => 'text', 'text' => 'Anthropic respondeu.']],
                'usage' => ['input_tokens' => 9, 'output_tokens' => 6],
            ]),
            $requests['gemini'][0] => Http::sequence()->push([
                'candidates' => [['content' => ['parts' => [['text' => 'Gemini respondeu.']]]]],
                'usageMetadata' => ['promptTokenCount' => 7, 'candidatesTokenCount' => 3],
            ])->push('', 302, ['Location' => 'https://example.invalid']),
        ]);

        foreach ($requests as $engine => [$endpoint, $header, $value]) {
            $this->patch($url.'/'.$engine, [
                'model' => 'test-model', 'enabled' => true, 'api_key' => 'fixture-key', 'daily_limit' => 5, 'output_limit' => 256,
            ])->assertRedirect();
            $this->post($url.'/'.$engine.'/testar')->assertRedirect()->assertSessionHas('aiReply');
            Http::assertSent(fn (OutboundRequest $request) => $request->url() === $endpoint && $request->hasHeader($header, $value));
        }
        Http::assertSent(fn (OutboundRequest $request) => $request->url() === $requests['openai'][0]
            && $request['store'] === false && $request['max_output_tokens'] === 128);
        Http::assertSent(fn (OutboundRequest $request) => $request->url() === $requests['anthropic'][0]
            && $request->hasHeader('anthropic-version', '2023-06-01') && $request['messages'][0]['role'] === 'user');
        Http::assertSent(fn (OutboundRequest $request) => $request->url() === $requests['gemini'][0]
            && $request['generationConfig']['maxOutputTokens'] === 128);
        $this->postJson($url.'/gemini/testar')->assertUnprocessable();
        $this->assertDatabaseHas('ai_usage', ['state' => 'failed', 'failure_code' => 'request']);
        $this->assertDatabaseCount('ai_usage', 4);
        Http::assertSentCount(4);
    }

    public function test_invalid_credentials_are_not_flushed_to_the_session(): void
    {
        $this->signIn('norte.test');
        $this->from('http://norte.test/admin/ia')->patch('http://norte.test/admin/ia/provedores/openai', [
            'model' => ' ', 'api_key' => 'fixture-secret-value', 'enabled' => true,
            'daily_limit' => 10, 'output_limit' => 256,
        ])->assertSessionHasErrors(['model'])->assertSessionMissing('_old_input.api_key');
    }

    public function test_editor_must_review_an_ai_suggestion_before_it_can_update_the_draft(): void
    {
        $tenant = $this->signIn('norte.test');
        $host = 'http://norte.test';
        $this->patch($host.'/admin/ia/provedores/openai', [
            'model' => 'test-model', 'enabled' => true, 'api_key' => 'fixture-key', 'daily_limit' => 5, 'output_limit' => 256,
        ])->assertRedirect();
        $this->post($host.'/admin/ia/prompts', ['task' => 'titles', 'instruction' => 'Proponha um título objetivo.'])->assertRedirect();
        $this->post($host.'/admin/artigos', ['title' => 'Título original', 'slug' => 'teste', 'body' => 'O evento foi confirmado para quinta-feira.'])->assertRedirect();
        $article = DB::table('articles')->where('tenant_id', $tenant)->value('id');
        $url = $host."/admin/artigos/{$article}/assistente";

        Http::preventStrayRequests();
        Http::fake(['https://api.openai.com/v1/responses' => Http::response([
            'output' => [['type' => 'message', 'content' => [['type' => 'output_text', 'text' => 'Evento confirmado para quinta-feira']]]],
            'usage' => ['input_tokens' => 80, 'output_tokens' => 10],
        ])]);
        $this->post($url, ['task' => 'titles', 'engine' => 'openai'])->assertRedirect();
        $suggestion = DB::table('ai_suggestions')->where('tenant_id', $tenant)->first();
        $this->assertSame('pending', $suggestion->state);
        $this->withoutVite()->get($url)->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Editorial/AiAssistant')->where('suggestions.data.0.baseline.title', 'Título original')
            ->where('suggestions.data.0.state', 'pending')
        );
        $this->post($url, ['task' => 'titles', 'engine' => 'openai'])->assertRedirect();
        $secondId = DB::table('ai_suggestions')->where('tenant_id', $tenant)->max('id');
        $this->assertDatabaseHas('articles', ['id' => $article, 'title' => 'Título original', 'revision' => 0]);
        Http::assertSent(fn (OutboundRequest $request) => str_contains($request['input'], 'confirmado para quinta-feira')
            && str_contains($request['instructions'], 'Use apenas as informações fornecidas'));

        $this->patch($url."/{$suggestion->id}", ['decision' => 'apply', 'field' => 'title', 'review_text' => 'Evento será realizado na quinta-feira'])
            ->assertRedirect();
        $this->assertDatabaseHas('articles', ['id' => $article, 'title' => 'Evento será realizado na quinta-feira', 'revision' => 1]);
        $this->assertDatabaseHas('ai_suggestions', ['id' => $suggestion->id, 'state' => 'applied']);
        $this->assertDatabaseHas('article_versions', ['article_id' => $article, 'revision' => 0]);
        $this->patchJson($url."/{$secondId}", ['decision' => 'apply', 'field' => 'title', 'review_text' => 'Outro título'])->assertUnprocessable();
        $this->assertDatabaseHas('ai_suggestions', ['id' => $secondId, 'state' => 'pending']);
        $this->patchJson($url."/{$suggestion->id}", ['decision' => 'reject'])->assertUnprocessable();
        $this->signIn('sul.test');
        $this->get("http://sul.test/admin/artigos/{$article}/assistente")->assertNotFound();
    }

    private function signIn(string $host, string $role = 'gestor'): int
    {
        $this->artisan('publisher:tenant-create', ['name' => $host, 'host' => $host])->assertSuccessful();
        $tenant = DB::table('domains')->where('host', $host)->value('tenant_id');
        $user = User::factory()->create();
        $this->artisan('publisher:member-create', ['host' => $host, 'email' => $user->email, 'role' => $role])->assertSuccessful();
        $this->actingAs($user)->withSession([EnsureTenantIdentity::SESSION_TENANT => $tenant]);

        return $tenant;
    }
}
