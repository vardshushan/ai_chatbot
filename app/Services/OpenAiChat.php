<?php

namespace App\Services;

use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\Client\RequestException;
use RuntimeException;

class OpenAiChat
{
    public function __construct(
        protected HttpFactory $http,
    ) {
    }

    /**
     * @param  array<int, array{role: string, content: string}>  $messages
     *
     * @throws RequestException
     */
    public function replyTo(array $messages): string
    {
        /** @var array{api_key: ?string, base_url: string, model: string, system_prompt: string, timeout: int} $config */
        $config = config('services.openai');

        $apiKey = $config['api_key'] ?? null;

        if (! filled($apiKey)) {
            throw new RuntimeException('OpenAI is not configured yet. Add OPENAI_API_KEY to your .env file.');
        }

        $response = $this->http
            ->baseUrl(rtrim($config['base_url'], '/'))
            ->withToken($apiKey)
            ->timeout((int) ($config['timeout'] ?? 30))
            ->acceptJson()
            ->asJson()
            ->post('/responses', [
                'model' => $config['model'],
                'instructions' => $config['system_prompt'],
                'input' => $messages,
            ])
            ->throw()
            ->json();

        $outputText = data_get($response, 'output_text');

        if (is_string($outputText) && filled($outputText)) {
            return trim($outputText);
        }

        $content = collect(data_get($response, 'output', []))
            ->flatMap(fn (array $item): array => data_get($item, 'content', []))
            ->filter(fn (mixed $item): bool => data_get($item, 'type') === 'output_text')
            ->pluck('text')
            ->filter(fn (mixed $text): bool => is_string($text) && filled($text))
            ->implode("\n\n");

        if (filled($content)) {
            return trim($content);
        }

        throw new RuntimeException('OpenAI returned an empty response.');
    }
}
