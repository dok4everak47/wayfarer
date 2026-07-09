<?php

namespace App\Services;

use App\Agent\Tools\AgentTool;
use App\Agent\Tools\ExchangeRateTool;
use App\Agent\Tools\PoiSearchTool;
use App\Agent\Tools\RouteTool;
use App\Agent\Tools\SubmitItineraryTool;
use App\Models\ItineraryDay;
use App\Models\ItineraryItem;
use App\Models\Trip;
use Illuminate\Support\Facades\DB;

/**
 * Phase 0 planning engine.
 *
 * Framework-agnostic domain service: it never touches request()/auth(). It is
 * driven by fromPrompt()->run() and returns a status=draft Trip. The LLM only
 * orchestrates; every factual value in the persisted plan must originate from
 * a tool response (hard constraint from CLAUDE.md).
 */
class TripPlannerAgent
{
    /** @var array<string, AgentTool> */
    protected array $tools;

    protected ?string $prompt = null;
    protected array $constraints = [];
    protected ?array $submittedPlan = null;
    protected int $searchCount = 0;

    public function __construct(protected LlmClient $client)
    {
        $this->tools = [
            'search_pois' => new PoiSearchTool(),
            'get_route' => new RouteTool(),
            'get_exchange_rate' => new ExchangeRateTool(),
            'submit_itinerary' => new SubmitItineraryTool(),
        ];
    }

    /** Fluent entry point. Resets all per-run state (critical if the agent
     *  instance is reused — e.g. via singleton binding or container cache). */
    public function fromPrompt(string $prompt, ?object $user = null, array $structured = []): self
    {
        $this->prompt = $prompt;
        $this->constraints = $structured;
        $this->submittedPlan = null;
        $this->searchCount = 0;

        return $this;
    }

    /** Run the tool-use loop and persist the resulting draft itinerary. */
    public function run(): Trip
    {
        if ($this->prompt === null) {
            throw new \RuntimeException('请先调用 fromPrompt() 再执行 run()。');
        }

        if (empty(config('agent.llm.api_key'))) {
            throw new \RuntimeException(
                '未设置 LLM API Key，请在 .env 中配置 DEEPSEEK_API_KEY 后启用规划功能。'
            );
        }

        $messages = [
            ['role' => 'user', 'content' => $this->buildUserPrompt()],
        ];
        $system = $this->systemPrompt();
        $toolSchemas = $this->toolSchemas();

        $maxRounds = (int) config('agent.llm.max_tool_rounds', 8);

        for ($round = 0; $round < $maxRounds; $round++) {
            $resp = $this->client->chat($messages, $toolSchemas, $system);
            $blocks = $resp['content'] ?? [];

            // Echo the assistant turn (incl. any tool_use blocks) back.
            $messages[] = ['role' => 'assistant', 'content' => $blocks];

            $toolResults = [];
            foreach ($blocks as $block) {
                if (($block['type'] ?? '') !== 'tool_use') {
                    continue;
                }
                $toolName = $block['name'] ?? '';
                $toolInput = $block['input'] ?? [];
                $result = $this->dispatchTool($toolName, $toolInput);

                // Only accept a final submit if the tool confirmed success.
                // An errored submit (e.g. empty days) must NOT be treated as
                // the final plan — otherwise we persist a degenerate trip and
                // break out of the loop. Let the model retry from the error.
                if ($toolName === 'submit_itinerary') {
                    $ok = is_array($result) && empty($result['error']);
                    if ($ok) {
                        $this->submittedPlan = $toolInput;
                    }
                }

                $toolResults[] = [
                    'type' => 'tool_result',
                    'tool_use_id' => $block['id'],
                    'content' => is_string($result)
                        ? $result
                        : json_encode($result, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_IGNORE),
                ];
            }

            if (empty($toolResults)) {
                // Model finished its turn without calling a tool.
                break;
            }

            $messages[] = ['role' => 'user', 'content' => $toolResults];

            if ($this->submittedPlan !== null) {
                break;
            }
        }

        if ($this->submittedPlan === null) {
            throw new \RuntimeException(
                '规划助手未能生成最终行程。'
            );
        }

        return $this->persist($this->submittedPlan);
    }

    /** Execute a single tool by name, isolating failures. */
    protected function dispatchTool(string $name, array $input): mixed
    {
        // Guardrail: stop the model from endlessly searching POIs and never
        // assembling the plan. Once the cap is hit, every further search_pois
        // call returns a neutral nudge so the model is forced to submit.
        if ($name === 'search_pois') {
            $this->searchCount++;
            if ($this->searchCount > 14) {
                return ['note' => '已收集到足够的 POI 数据，请停止搜索并立即调用 '
                    .'submit_itinerary 提交完整行程（必须包含 trip_title 与完整的 days 数组，不得为空）。'];
            }
        }

        $tool = $this->tools[$name] ?? null;
        if (! $tool) {
            return ['error' => "unknown tool: {$name}"];
        }
        try {
            $r = $tool->run($input);
            return $r;
        } catch (\Throwable $e) {
            return ['error' => $e->getMessage()];
        }
    }

    /** Map the LLM-submitted plan to the database. */
    protected function persist(array $plan): Trip
    {
        $c = $this->constraints;

        return DB::transaction(function () use ($plan, $c) {
            $trip = Trip::create([
                'user_id' => $c['user_id'] ?? null,
                'title' => $plan['trip_title'] ?? '未命名行程',
                'origin' => $c['origin'] ?? null,
                'destination' => $c['destination'] ?? null,
                'start_date' => $c['start_date'] ?? null,
                'end_date' => $c['end_date'] ?? null,
                'constraints' => $this->constraints,
                'pace' => $c['pace'] ?? null,
                'status' => 'draft',
                'budget_total' => $plan['budget_total'] ?? null,
                'currency' => $plan['currency'] ?? 'CNY',
            ]);

            $totalDays = max(1, count($plan['days'] ?? []));
            $perDayBudget = isset($plan['budget_total']) && $plan['budget_total'] > 0
                ? (float) $plan['budget_total'] / $totalDays
                : null;

            foreach (($plan['days'] ?? []) as $idx => $day) {
                $dayModel = ItineraryDay::create([
                    'trip_id' => $trip->id,
                    'day_index' => $idx + 1,
                    'date' => $day['date'] ?? null,
                    'day_budget' => isset($day['day_budget']) && $day['day_budget'] !== null
                        ? (float) $day['day_budget']
                        : $perDayBudget,
                ]);

                foreach (($day['items'] ?? []) as $order => $item) {
                    ItineraryItem::create([
                        'day_id' => $dayModel->id,
                        'type' => $item['type'] ?? 'poi',
                        'title' => $item['title'] ?? '（未命名）',
                        'meta' => $item['meta'] ?? null,
                        'start_at' => $item['start_at'] ?? null,
                        'duration_min' => $item['duration_min'] ?? null,
                        'sort_order' => $order,
                    ]);
                }
            }

            return $trip;
        });
    }

    protected function toolSchemas(): array
    {
        return array_map(function (AgentTool $tool) {
            return [
                'name' => $tool->name(),
                'description' => $this->toolDescription($tool->name()),
                'input_schema' => $tool->schema(),
            ];
        }, array_values($this->tools));
    }

    protected function toolDescription(string $name): string
    {
        return match ($name) {
            'search_pois' => 'Search OpenStreetMap (Nominatim) for places/POIs by name or area. Returns real lat/lon.',
            'get_route' => 'Compute route distance/duration between two coordinates via OpenRouteService.',
            'get_exchange_rate' => 'Get live FX rates for budget conversion. Returns real rates.',
            'submit_itinerary' => 'Submit the FINAL complete itinerary once all factual data is gathered from tools.',
            default => '',
        };
    }

    protected function buildUserPrompt(): string
    {
        $json = json_encode($this->constraints, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

        return <<<PROMPT
请根据下方的结构化约束条件与自然语言需求规划一次旅行。

约束条件（JSON）：
{$json}

需求：
{$this->prompt}

要求：
- 调用工具（search_pois、get_route、get_exchange_rate）获取真实的坐标、距离与汇率。
- 不得编造时间、坐标、价格或链接，只能使用工具返回的数据。
- 当行程完整且基于工具数据后，调用 submit_itinerary 一次提交完整行程。
PROMPT;
    }

    protected function systemPrompt(): string
    {
        return <<<'SYSTEM'
你是 Wayfarer，一个旅行规划助手。你只负责编排协调，绝不编造事实。

规划原则：
- 每天最多安排 3 个主要活动，并预留缓冲时间。
- 将地理位置相近的景点安排在同一半天，尽量减少折返。
- 相邻行程之间至少预留 30 分钟用于交通。
- 初始预算分配建议：交通 40% / 住宿 35% / 活动 15% / 餐饮 10%。

流程：
1. 解析用户给出的约束条件与自然语言需求。
2. 使用工具获取真实数据（通过 search_pois 获取坐标、get_route 获取路线时长、get_exchange_rate 获取汇率）。
3. 编排逐日行程，确保所有经纬度、价格、链接均来自工具返回的真实数据。
4. 当所有事实字段都已基于工具数据时，调用 submit_itinerary 一次提交完整行程。在事实数据齐备前不要调用。

效率与质量约束：
- 每个 POI 只需搜索一次，不要在多轮中重复搜索相同地点；总搜索次数控制在合理范围内（约 8–15 次），尽早进入编排阶段。
- submit_itinerary 的入参必须是包含 trip_title 与完整 days 数组的非空对象；绝不允许传入空对象或空数组。如果数据尚未齐全，继续搜索，不要提交空行程。
- 每日 items 的经纬度必须来自 search_pois 的真实返回；不得编造。

输出语言：所有行程标题、备注等面向用户的内容使用中文。
SYSTEM;
    }
}
