<?php

namespace App\Modules\AI;

use App\Modules\Editorial\Article;
use App\Modules\Tenancy\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AiAdminController
{
    public function index(Request $request): Response
    {
        $tenant = $this->tenant($request);
        $providers = AiProvider::forPortal($tenant)->orderBy('engine')->get()->keyBy(fn (AiProvider $provider) => $provider->engine->value);
        $day = now(Article::EDITORIAL_TIMEZONE)->toDateString();
        $counts = DB::table('ai_usage')->where(['tenant_id' => $tenant->id, 'day' => $day])
            ->groupBy('provider_id')->selectRaw('provider_id, COUNT(*) as total')->pluck('total', 'provider_id');
        $prompts = AiPrompt::forPortal($tenant)->whereIn('id', AiPrompt::forPortal($tenant)->selectRaw('max(id)')->groupBy('task'))
            ->orderBy('task')->get(['task', 'version', 'instruction']);

        return Inertia::render('Admin/Ai', [
            'portal' => $tenant->name,
            'providers' => array_map(function (AiEngine $engine) use ($providers, $counts): array {
                $provider = $providers->get($engine->value);

                return [
                    'engine' => $engine->value, 'label' => $engine->label(),
                    'model' => $provider?->model, 'enabled' => $provider?->enabled ?? false,
                    'hasKey' => $provider?->getRawOriginal('secret') !== null,
                    'dailyLimit' => (int) ($provider?->daily_limit ?? 15),
                    'outputLimit' => (int) ($provider?->output_limit ?? 512),
                    'usedToday' => (int) ($counts[$provider?->id] ?? 0),
                ];
            }, AiEngine::cases()),
            'tasks' => AiPrompt::TASKS,
            'prompts' => $prompts,
            'usage' => DB::table('ai_usage')->join('ai_providers', 'ai_providers.id', '=', 'ai_usage.provider_id')
                ->where('ai_usage.tenant_id', $tenant->id)->orderByDesc('ai_usage.id')->paginate(20, [
                    'ai_usage.id', 'engine', 'ai_usage.model', 'task', 'state', 'input_tokens', 'output_tokens', 'cost_usd', 'day',
                ]),
            'status' => $request->session()->get('status'),
            'aiReply' => $request->session()->get('aiReply'),
        ]);
    }

    public function provider(Request $request, AiEngine $engine): RedirectResponse
    {
        $tenant = $this->tenant($request);
        $modelPattern = $engine === AiEngine::Gemini ? '/\A[A-Za-z0-9][A-Za-z0-9._-]{0,150}\z/' : '#\A[A-Za-z0-9][A-Za-z0-9._:/-]{0,150}\z#';
        $data = $request->validate([
            'model' => ['required', 'string', 'regex:'.$modelPattern],
            'enabled' => ['required', 'boolean'],
            'api_key' => ['nullable', 'string', 'regex:/\A[\x21-\x7e]{1,512}\z/'],
            'daily_limit' => ['required', 'integer', 'min:1', 'max:1000'],
            'output_limit' => ['required', 'integer', 'min:32', 'max:8192'],
            'remove_key' => ['sometimes', 'boolean'],
        ], [
            'model.required' => 'Informe o ID do modelo.',
            'model.regex' => 'Informe um ID de modelo no formato usado pelo provedor.',
            'api_key.regex' => 'Use uma chave de API sem espaços ou quebras de linha.',
        ]);

        DB::transaction(function () use ($tenant, $engine, $data, $request): void {
            $portal = Tenant::where('active', true)->lockForUpdate()->findOrFail($tenant->id);
            $provider = AiProvider::forPortal($portal)->where('engine', $engine->value)->first() ?? new AiProvider;
            $remove = (bool) ($data['remove_key'] ?? false);
            if ($remove && ! empty($data['api_key'])) {
                throw ValidationException::withMessages(['api_key' => 'Escolha substituir ou remover a chave.']);
            }
            $key = $data['api_key'] ?? null;
            if ($data['enabled'] && ($remove || ($key === null && $provider->getRawOriginal('secret') === null))) {
                throw ValidationException::withMessages(['api_key' => 'Informe uma chave para ativar o provedor.']);
            }
            $provider->forceFill([
                'tenant_id' => $tenant->id, 'engine' => $engine, 'model' => $data['model'],
                'enabled' => $data['enabled'], 'daily_limit' => $data['daily_limit'], 'output_limit' => $data['output_limit'],
            ]);
            if ($remove || $key !== null) {
                $provider->secret = $remove ? null : $key;
            }
            $provider->save();
            $this->audit($request, $tenant, 'ai.provider_configured');
        });

        return back()->with('status', 'Configuração do provedor salva.');
    }

    public function prompt(Request $request): RedirectResponse
    {
        $tenant = $this->tenant($request);
        $data = $request->validate([
            'task' => ['required', Rule::in(array_keys(AiPrompt::TASKS))],
            'instruction' => ['required', 'string', 'max:4000'],
        ]);

        DB::transaction(function () use ($tenant, $data, $request): void {
            Tenant::where('active', true)->lockForUpdate()->findOrFail($tenant->id);
            $current = AiPrompt::current($tenant, $data['task']);
            if ($current?->instruction !== $data['instruction']) {
                AiPrompt::forPortal($tenant)->insert([
                    'tenant_id' => $tenant->id, 'task' => $data['task'], 'version' => ($current?->version ?? 0) + 1,
                    'instruction' => $data['instruction'], 'user_id' => $request->user()->id, 'created_at' => now(),
                ]);
                $this->audit($request, $tenant, 'ai.prompt_updated');
            }
        });

        return back()->with('status', 'Prompt salvo.');
    }

    public function test(Request $request, AiEngine $engine, AiExecution $execution): RedirectResponse
    {
        $tenant = $this->tenant($request);
        $reply = $execution->run($tenant, $request->user(), $engine, 'test', 'Confirme a conexão com uma frase curta.');

        return back()->with(['status' => 'O provedor respondeu ao teste.', 'aiReply' => mb_substr($reply['text'], 0, 600)]);
    }

    private function tenant(Request $request): Tenant
    {
        $tenant = $request->attributes->get(Tenant::class);
        Gate::authorize('update', $tenant);

        return $tenant;
    }

    private function audit(Request $request, Tenant $tenant, string $event): void
    {
        DB::table('audit_logs')->insert([
            'tenant_id' => $tenant->id, 'user_id' => $request->user()->id, 'event' => $event, 'created_at' => now(),
        ]);
    }
}
