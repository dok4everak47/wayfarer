<?php

namespace App\Providers;

use App\Services\AnthropicClient;
use App\Services\DeepSeekClient;
use App\Services\LlmClient;
use App\Services\TripPlannerAgent;
use Illuminate\Support\ServiceProvider;

class AgentServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Bind the active LLM client based on config('agent.llm.provider').
        $this->app->singleton(LlmClient::class, function () {
            $provider = config('agent.llm.provider', 'deepseek');

            if ($provider === 'anthropic') {
                $cfg = config('agent.anthropic');

                return new AnthropicClient(
                    apiKey: $cfg['api_key'] ?? '',
                    model: $cfg['model'] ?? 'claude-sonnet-4-20250514',
                    maxTokens: (int) ($cfg['max_tokens'] ?? 4096),
                    baseUrl: $cfg['base_url'] ?? 'https://api.anthropic.com/v1/messages',
                    apiVersion: $cfg['version'] ?? '2023-06-01',
                );
            }

            // Default: DeepSeek (OpenAI-compatible).
            $cfg = config('agent.llm');

            return new DeepSeekClient(
                apiKey: $cfg['api_key'] ?? '',
                model: $cfg['model'] ?? 'deepseek-chat',
                baseUrl: $cfg['base_url'] ?? 'https://api.deepseek.com',
                maxTokens: (int) ($cfg['max_tokens'] ?? 4096),
            );
        });

        $this->app->bind(TripPlannerAgent::class, function () {
            return new TripPlannerAgent($this->app->make(LlmClient::class));
        });
    }
}
