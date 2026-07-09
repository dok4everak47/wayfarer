<?php

namespace App\Agent\Tools;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Routing via OpenRouteService. Requires OPENROUTESERVICE_API_KEY in .env.
 * If no key is configured the tool degrades gracefully to a clear stub so the
 * agent loop never hard-fails (per CLAUDE.md "graceful missing-key handling").
 */
class RouteTool implements AgentTool
{
    public function name(): string
    {
        return 'get_route';
    }

    public function schema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'start_lat' => ['type' => 'number', 'description' => 'Origin latitude.'],
                'start_lon' => ['type' => 'number', 'description' => 'Origin longitude.'],
                'end_lat' => ['type' => 'number', 'description' => 'Destination latitude.'],
                'end_lon' => ['type' => 'number', 'description' => 'Destination longitude.'],
                'profile' => [
                    'type' => 'string',
                    'enum' => ['driving-car', 'foot-walking', 'cycling-regular'],
                    'default' => 'driving-car',
                ],
            ],
            'required' => ['start_lat', 'start_lon', 'end_lat', 'end_lon'],
        ];
    }

    public function run(array $args): mixed
    {
        $apiKey = config('agent.openrouteservice.api_key');
        if (! $apiKey) {
            // Neutral note (no `error` key): the agent loop must not treat a
            // missing ORS key as a hard failure and waste rounds retrying. The
            // plan simply omits route distance/duration.
            return [
                'note' => 'OpenRouteService not configured; route distance/duration omitted from plan.',
            ];
        }

        $profile = $args['profile'] ?? 'driving-car';
        $coords = [
            [(float) $args['start_lon'], (float) $args['start_lat']],
            [(float) $args['end_lon'], (float) $args['end_lat']],
        ];

        $cacheKey = 'route:'.md5(json_encode([$coords, $profile]));
        $ttl = (int) config('agent.openrouteservice.cache_ttl', 86400);

        return Cache::remember($cacheKey, $ttl, function () use ($apiKey, $profile, $coords) {
            $url = config('agent.openrouteservice.base_url').'/'.$profile;
            $response = Http::withHeaders([
                'Authorization' => $apiKey,
                'Content-Type' => 'application/json',
            ])->timeout(15)->post($url, ['coordinates' => $coords]);

            if (! $response->successful()) {
                return ['error' => 'openrouteservice request failed: '.$response->status()];
            }

            $data = $response->json();
            $summary = $data['routes'][0]['summary'] ?? null;
            if (! $summary) {
                return ['error' => 'no route found'];
            }

            return [
                'distance_km' => round($summary['distance'] / 1000, 2),
                'duration_min' => round($summary['duration'] / 60),
                'profile' => $profile,
            ];
        });
    }
}
