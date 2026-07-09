<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

/**
 * Thin wrapper around the Anthropic Messages API (tool/function calling).
 * Holds no domain logic — just transport + auth.
 */
class AnthropicClient implements LlmClient
{
    public function __construct(
        protected string $apiKey,
        protected string $model,
        protected int $maxTokens,
        protected string $baseUrl,
        protected string $apiVersion,
    ) {}

    /**
     * Send a messages request and return the decoded JSON response.
     *
     * @param  array  $messages  Anthropic message list
     * @param  array  $tools     Tool definitions (name/description/input_schema)
     * @param  string $system    System prompt
     */
    public function chat(array $messages, array $tools, string $system): array
    {
        $response = Http::withHeaders([
            'x-api-key' => $this->apiKey,
            'anthropic-version' => $this->apiVersion,
            'content-type' => 'application/json',
        ])
            ->timeout(60)
            ->post($this->baseUrl, [
                'model' => $this->model,
                'max_tokens' => $this->maxTokens,
                'system' => $system,
                'tools' => $tools,
                'messages' => $messages,
            ]);

        if (! $response->successful()) {
            throw new \RuntimeException(
                'Anthropic API error '.$response->status().': '.$response->body()
            );
        }

        return $response->json();
    }
}
