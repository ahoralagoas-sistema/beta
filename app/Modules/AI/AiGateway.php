<?php

namespace App\Modules\AI;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class AiGateway
{
    public function complete(AiProvider $provider, string $instruction, string $input, int $outputLimit): array
    {
        $client = Http::asJson()->acceptJson()->connectTimeout(5)->timeout(20)->withoutRedirecting();
        try {
            $response = $this->send($client, $provider, $instruction, $input, $outputLimit);
        } catch (ConnectionException) {
            throw new AiProviderFailure('connection');
        } catch (DecryptException) {
            throw new AiProviderFailure('credentials');
        }

        if (! $response->successful()) {
            throw new AiProviderFailure(match ($response->status()) {
                401, 403 => 'credentials',
                402, 429 => 'quota',
                default => 'request',
            });
        }

        $payload = $response->json();
        if (! is_array($payload)) {
            throw new AiProviderFailure('empty');
        }

        [$text, $inputTokens, $outputTokens, $cost] = $this->extract($provider->engine, $payload);
        $usage = [
            'input_tokens' => $this->tokenCount($inputTokens),
            'output_tokens' => $this->tokenCount($outputTokens),
            'cost_usd' => $provider->engine === AiEngine::OpenRouter && is_numeric($cost) && $cost >= 0 && $cost < 100000000
                ? number_format((float) $cost, 8, '.', '') : null,
        ];
        if ($text === '') {
            throw new AiProviderFailure('empty', $usage);
        }

        return ['text' => mb_substr($text, 0, 48000)] + $usage;
    }

    private function send(PendingRequest $client, AiProvider $provider, string $instruction, string $input, int $limit): Response
    {
        return match ($provider->engine) {
            AiEngine::OpenAI => $client->withToken($provider->secret)->post('https://api.openai.com/v1/responses', [
                'model' => $provider->model, 'instructions' => $instruction, 'input' => $input,
                'max_output_tokens' => $limit, 'store' => false,
            ]),
            AiEngine::Anthropic => $client->withHeaders(['x-api-key' => $provider->secret, 'anthropic-version' => '2023-06-01'])
                ->post('https://api.anthropic.com/v1/messages', [
                    'model' => $provider->model, 'system' => $instruction, 'max_tokens' => $limit,
                    'messages' => [['role' => 'user', 'content' => $input]],
                ]),
            AiEngine::Gemini => $client->withHeaders(['x-goog-api-key' => $provider->secret])
                ->post('https://generativelanguage.googleapis.com/v1beta/models/'.rawurlencode($provider->model).':generateContent', [
                    'systemInstruction' => ['parts' => [['text' => $instruction]]],
                    'contents' => [['role' => 'user', 'parts' => [['text' => $input]]]],
                    'generationConfig' => ['maxOutputTokens' => $limit],
                ]),
            AiEngine::OpenRouter => $client->withToken($provider->secret)->post('https://openrouter.ai/api/v1/chat/completions', [
                'model' => $provider->model, 'max_tokens' => $limit, 'stream' => false,
                'messages' => [['role' => 'system', 'content' => $instruction], ['role' => 'user', 'content' => $input]],
            ]),
        };
    }

    private function extract(AiEngine $engine, array $payload): array
    {
        $text = match ($engine) {
            AiEngine::OpenAI => $this->joinedText(collect($payload['output'] ?? [])->where('type', 'message')
                ->pluck('content')->flatten(1)->where('type', 'output_text')->all()),
            AiEngine::Anthropic => $this->joinedText(collect($payload['content'] ?? [])->where('type', 'text')->all()),
            AiEngine::Gemini => $this->joinedText(collect(data_get($payload, 'candidates.0.content.parts', []))
                ->reject(fn ($part) => data_get($part, 'thought') === true)->all()),
            AiEngine::OpenRouter => data_get($payload, 'choices.0.message.content'),
        };
        [$incoming, $outgoing] = match ($engine) {
            AiEngine::OpenAI, AiEngine::Anthropic => ['usage.input_tokens', 'usage.output_tokens'],
            AiEngine::Gemini => ['usageMetadata.promptTokenCount', 'usageMetadata.candidatesTokenCount'],
            AiEngine::OpenRouter => ['usage.prompt_tokens', 'usage.completion_tokens'],
        };

        return [is_string($text) ? trim($text) : '', data_get($payload, $incoming), data_get($payload, $outgoing), data_get($payload, 'usage.cost')];
    }

    private function joinedText(array $parts): string
    {
        return collect($parts)->pluck('text')->filter(fn ($value) => is_string($value))->implode("\n");
    }

    private function tokenCount(mixed $value): ?int
    {
        return is_int($value) && $value >= 0 && $value <= 1000000000 ? $value : null;
    }
}
