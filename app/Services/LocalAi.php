<?php

namespace App\Services;

use App\Exceptions\AiUnavailable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Talks to a local model on Ollama (https://ollama.com). Runs on our own machine:
 * customer data never goes to a cloud AI service.
 *
 * The model must answer in JSON that matches a schema (Ollama "structured outputs"),
 * so the app reads fields instead of parsing free text.
 */
class LocalAi
{
    public function enabled(): bool
    {
        return (bool) config('services.ollama.enabled');
    }

    /**
     * @param  array<string, mixed>  $schema  JSON schema the answer must follow
     * @return array<string, mixed>  the decoded answer
     *
     * @throws AiUnavailable
     */
    public function json(string $system, string $user, array $schema): array
    {
        if (! $this->enabled()) {
            throw new AiUnavailable('AI features are switched off (AI_ENABLED=false).');
        }

        try {
            $response = Http::baseUrl(config('services.ollama.url'))
                ->timeout(config('services.ollama.timeout'))
                ->withHeaders(array_filter(['X-Bridge-Key' => config('services.ollama.bridge_key')]))
                ->post('/api/chat', [
                    'model' => config('services.ollama.model'),
                    'stream' => false,
                    'think' => false,              // qwen3: skip the long "thinking" step, answer directly
                    'format' => $schema,           // force JSON in this shape
                    'options' => ['temperature' => 0.2], // low = steady, factual answers
                    'messages' => [
                        ['role' => 'system', 'content' => $system],
                        ['role' => 'user', 'content' => $user],
                    ],
                ]);
        } catch (ConnectionException $e) {
            Log::warning('Ollama not reachable', ['error' => $e->getMessage()]);
            throw new AiUnavailable('The local AI model is not reachable right now.', previous: $e);
        }

        if ($response->failed()) {
            Log::warning('Ollama error', ['status' => $response->status(), 'body' => $response->body()]);
            throw new AiUnavailable('The local AI model returned an error.');
        }

        $answer = json_decode((string) $response->json('message.content'), true);

        if (! is_array($answer)) {
            throw new AiUnavailable('The AI answer was not valid JSON.');
        }

        return $answer;
    }
}
