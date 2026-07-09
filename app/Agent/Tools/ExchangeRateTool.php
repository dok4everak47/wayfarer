<?php

namespace App\Agent\Tools;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * FX rates. Uses a free, no-key endpoint (open.er-api.com, same response shape
 * as exchangerate.host). Swap via FX_BASE_URL / EXCHANGE_RATE_API_KEY in .env.
 * Results cached (default 1h) per the caching hard constraint.
 */
class ExchangeRateTool implements AgentTool
{
    public function name(): string
    {
        return 'get_exchange_rate';
    }

    public function schema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'base' => [
                    'type' => 'string',
                    'description' => 'Base currency code, e.g. "USD".',
                    'default' => 'USD',
                ],
                'symbols' => [
                    'type' => 'string',
                    'description' => 'Comma-separated target codes, e.g. "EUR,JPY". Leave empty for all.',
                ],
            ],
            'required' => ['base'],
        ];
    }

    public function run(array $args): mixed
    {
        $base = strtoupper(trim((string) ($args['base'] ?? 'USD')));
        $symbols = isset($args['symbols']) ? strtoupper(trim((string) $args['symbols'])) : '';

        $cacheKey = 'fx:'.md5($base.':'.$symbols);
        $ttl = (int) config('agent.fx.cache_ttl', 3600);

        return Cache::remember($cacheKey, $ttl, function () use ($base, $symbols) {
            $url = rtrim(config('agent.fx.base_url'), '/').'/latest/'.$base;
            $apiKey = config('agent.fx.api_key');
            $headers = $apiKey ? ['apikey' => $apiKey] : [];

            $response = Http::withHeaders($headers)->timeout(15)->get($url);
            if (! $response->successful()) {
                return ['error' => 'fx request failed: '.$response->status()];
            }

            $data = $response->json();
            if (($data['result'] ?? null) !== 'success' || ! isset($data['rates'])) {
                return ['error' => 'fx response missing rates'];
            }

            $rates = $data['rates'];
            if ($symbols !== '') {
                $wanted = array_filter(array_map('trim', explode(',', $symbols)));
                $rates = array_intersect_key($rates, array_flip($wanted));
            }

            return [
                'base' => $base,
                'rates' => $rates,
                'as_of' => $data['time_last_update_utc'] ?? null,
            ];
        });
    }
}
