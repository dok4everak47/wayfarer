<?php

namespace App\Agent\Tools;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * POI search via Photon (Komoot, OpenStreetMap-based). Free, no API key.
 *
 * Why Photon (not Nominatim): Nominatim aggressively blocks many IP ranges
 * (datacenter/VPN) with HTTP 403, which made it unusable from common dev/cloud
 * environments. Photon serves the same OSM data, needs no key, and returns
 * locale-appropriate (e.g. Chinese) place names — better suited for CN users.
 *
 * Keeps a gentle rate limit + 24h response cache (per CLAUDE.md hard constraints).
 */
class PoiSearchTool implements AgentTool
{
    public function name(): string
    {
        return 'search_pois';
    }

    public function schema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'query' => [
                    'type' => 'string',
                    'description' => 'Free-text place search, e.g. "宽窄巷子 成都" or "Louvre Museum Paris".',
                ],
                'limit' => [
                    'type' => 'integer',
                    'description' => 'Max results to return (1-20).',
                    'default' => 8,
                ],
            ],
            'required' => ['query'],
        ];
    }

    public function run(array $args): mixed
    {
        $query = trim((string) ($args['query'] ?? ''));
        if ($query === '') {
            return ['error' => 'query is required'];
        }
        $limit = min(20, max(1, (int) ($args['limit'] ?? 8)));

        $cacheKey = 'poi:'.md5(strtolower($query).':'.$limit);
        $ttl = (int) config('agent.poi.cache_ttl', 86400);

        return Cache::remember($cacheKey, $ttl, function () use ($query, $limit) {
            $this->respectRateLimit();

            $url = config('agent.poi.base_url', 'https://photon.komoot.io/api');

            $response = Http::timeout(15)->get($url, [
                'q' => $query,
                'limit' => $limit,
            ]);

            if (! $response->successful()) {
                return ['error' => 'poi request failed: '.$response->status()];
            }

            $data = $response->json();
            $features = $data['features'] ?? [];
            if (! is_array($features)) {
                return ['error' => 'unexpected poi response'];
            }

            return array_map(function ($f) {
                $props = $f['properties'] ?? [];
                $coords = $f['geometry']['coordinates'] ?? [null, null];

                $name = $props['name'] ?? null;
                if (! $name) {
                    $parts = array_filter([
                        $props['street'] ?? null,
                        $props['city'] ?? null,
                        $props['state'] ?? null,
                    ]);
                    $name = implode(', ', $parts) ?: null;
                }

                return [
                    'name' => $name,
                    'lat' => isset($coords[1]) ? (float) $coords[1] : null,
                    'lon' => isset($coords[0]) ? (float) $coords[0] : null,
                    'type' => $props['osm_value'] ?? null,
                    'category' => $props['osm_key'] ?? null,
                    'city' => $props['city'] ?? null,
                    'country' => $props['country'] ?? null,
                ];
            }, $features);
        });
    }

    /** Serialize calls to be polite to the free Photon endpoint. */
    private function respectRateLimit(): void
    {
        $minGapMs = (int) config('agent.poi.rate_limit_ms', 250);
        $last = (float) Cache::get('poi:last_call', 0);
        $now = microtime(true) * 1000;
        $elapsed = $now - $last;
        if ($elapsed < $minGapMs) {
            usleep((int) (($minGapMs - $elapsed) * 1000));
        }
        Cache::forever('poi:last_call', microtime(true) * 1000);
    }
}
