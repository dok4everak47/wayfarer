<?php

namespace App\Agent\Tools;

/**
 * Terminal tool: the LLM calls this exactly once with the fully-assembled,
 * tool-grounded itinerary. This adapter validates the shape and returns a
 * confirmation; the TripPlannerAgent captures the input and persists it to
 * the database (DB writes stay in the domain service, not the tool).
 */
class SubmitItineraryTool implements AgentTool
{
    public function name(): string
    {
        return 'submit_itinerary';
    }

    public function schema(): array
    {
        return [
            'type' => 'object',
            'description' => 'Finalize the plan. Submit the COMPLETE itinerary here. Every coordinate, '
                .'price and link must come from prior tool responses — never fabricate values.',
            'properties' => [
                'trip_title' => ['type' => 'string'],
                'currency' => ['type' => 'string', 'description' => 'ISO currency, e.g. "USD".', 'default' => 'USD'],
                'budget_total' => ['type' => 'number', 'description' => 'Total trip budget if known.'],
                'days' => [
                    'type' => 'array',
                    'items' => [
                        'type' => 'object',
                        'properties' => [
                            'date' => ['type' => 'string', 'description' => 'YYYY-MM-DD'],
                            'day_budget' => [
                                'type' => 'number',
                                'description' => '该日预算（可选）。不填则按总预算均分。',
                            ],
                            'items' => [
                                'type' => 'array',
                                'items' => [
                                    'type' => 'object',
                                    'properties' => [
                                        'type' => [
                                            'type' => 'string',
                                            'enum' => ['flight', 'hotel', 'poi', 'transit', 'meal', 'buffer'],
                                        ],
                                        'title' => ['type' => 'string'],
                                        'start_at' => ['type' => 'string', 'description' => 'HH:MM (24h), optional'],
                                        'duration_min' => ['type' => 'integer', 'description' => 'Estimated minutes, optional'],
                                        'meta' => [
                                            'type' => 'object',
                                            'description' => 'Real data only: lat, lon, price, currency, booking_link, note',
                                            'properties' => [
                                                'lat' => ['type' => 'number'],
                                                'lon' => ['type' => 'number'],
                                                'price' => ['type' => 'number'],
                                                'currency' => ['type' => 'string'],
                                                'booking_link' => ['type' => 'string'],
                                                'note' => ['type' => 'string'],
                                            ],
                                        ],
                                    ],
                                    'required' => ['type', 'title'],
                                ],
                            ],
                        ],
                        'required' => ['date', 'items'],
                    ],
                ],
            ],
            'required' => ['trip_title', 'days', 'budget_total'],
        ];
    }

    public function run(array $args): mixed
    {
        $title = $args['trip_title'] ?? '(untitled)';
        $days = $args['days'] ?? [];
        $count = is_array($days) ? count($days) : 0;

        if ($count === 0) {
            return ['error' => 'submit_itinerary requires at least one day with items.'];
        }

        // PRD §9: 预算必须返回总预算与每日预算 —— 服务端强制，而非仅依赖 LLM 自觉。
        $budget = $args['budget_total'] ?? null;
        if (! is_numeric($budget) || (float) $budget <= 0) {
            return ['error' => 'budget_total is required and must be > 0 (PRD §9: 必须返回总预算).'];
        }

        // Server-side structured-output validation. The JSON schema above is only
        // a hint to the LLM; here we actually enforce the shape so a degenerate
        // plan can never be persisted. Any error becomes a tool_result the model
        // sees and can retry from (matches "失败任务必须可重试").
        foreach ($days as $di => $day) {
            if (empty($day['date'])) {
                return ['error' => "day #".($di + 1)." is missing a 'date' (YYYY-MM-DD)."];
            }
            $items = $day['items'] ?? [];
            if (! is_array($items) || count($items) === 0) {
                return ['error' => "day #".($di + 1)." has no items."];
            }
            foreach ($items as $ii => $item) {
                $type = $item['type'] ?? null;
                $itemTitle = trim((string) ($item['title'] ?? ''));
                if (! is_string($type) || $type === '') {
                    return ['error' => "day #".($di + 1)." item #".($ii + 1)." is missing 'type'."];
                }
                if ($itemTitle === '') {
                    return ['error' => "day #".($di + 1)." item #".($ii + 1)." is missing 'title'."];
                }
            }
        }

        return [
            'ok' => true,
            'message' => "Itinerary \"{$title}\" accepted with {$count} day(s). Persisting draft.",
        ];
    }
}
