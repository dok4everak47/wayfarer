<?php

namespace Tests\Feature;

use App\Agent\Tools\AgentTool;
use App\Agent\Tools\SubmitItineraryTool;
use App\Jobs\GenerateTripJob;
use App\Models\ItineraryDay;
use App\Models\PlannerRun;
use App\Models\Trip;
use App\Models\User;
use App\Services\LlmClient;
use App\Services\TripPlannerAgent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use ReflectionProperty;
use Tests\TestCase;

/**
 * 复杂端到端测试（离线、确定性）。
 *
 * 做法：用「假的 LLM 客户端」(FakeLlmClient) 按脚本逐轮返回 tool_use 回合，
 * 用「假工具」(Reflection 注入) 返回确定性数据，避免真实网络请求（Photon /
 * OpenRouteService / 汇率 API）。这样能稳定覆盖真实代码路径：
 *
 *   A. 多城 / 多币种 / 多日行程 + 每日预算拆分 + POI 真实坐标
 *   B. submit_itinerary 守卫：空 days 必须被拒绝，不能生成退化行程（P1 修复点）
 *   C. 异步队列任务状态流转：PlanRunner + GenerateTripJob（P1 异步生成）
 *   D. .ics 与 .txt 导出（含状态置为 exported 的 CHECK 约束）
 *
 * 运行：php artisan test --filter=TripPlannerComplexTest
 */
class TripPlannerComplexTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Auth middleware now protects /trips/{id}/export.* — authenticate as a test user.
        $this->actingAs(User::factory()->create(['is_admin' => true]));
    }

    // 测试库与假 api_key 已在 phpunit.xml 的 <env> 中锁定（最早引导阶段生效，
    // 连 RefreshDatabase 的 migrate:fresh 子进程也使用专用测试库，不会碰开发库）。

    // ---- 假 LLM 客户端：按脚本逐次返回回合 ----
    private function fakeClient(array $script): LlmClient
    {
        return new class($script) implements LlmClient
        {
            public array $script;
            public int $i = 0;
            public int $calls = 0;

            public function __construct(array $script)
            {
                $this->script = $script;
            }

            public function chat(array $messages, array $tools, string $system): array
            {
                $this->calls++;
                if ($this->i >= count($this->script)) {
                    return ['stop_reason' => 'end_turn', 'content' => [['type' => 'text', 'text' => 'done']]];
                }

                return $this->script[$this->i++];
            }
        };
    }

    // ---- 假工具：返回确定性数据，绝不联网 ----
    private function fakeTools(): array
    {
        $poi = new class implements AgentTool
        {
            public function name(): string
            {
                return 'search_pois';
            }

            public function schema(): array
            {
                return [];
            }

            public function run(array $args): mixed
            {
                $q = strtolower($args['query'] ?? '');
                if (str_contains($q, '浅草') || str_contains($q, 'asakusa')) {
                    return [['name' => '浅草寺', 'lat' => 35.7148, 'lon' => 139.7967, 'city' => '东京', 'country' => '日本']];
                }
                if (str_contains($q, '伏见') || str_contains($q, 'fushimi')) {
                    return [['name' => '伏见稻荷大社', 'lat' => 34.9671, 'lon' => 135.7727, 'city' => '京都', 'country' => '日本']];
                }
                if (str_contains($q, '岚山') || str_contains($q, 'arashiyama')) {
                    return [['name' => '岚山竹林', 'lat' => 35.0094, 'lon' => 135.6643, 'city' => '京都', 'country' => '日本']];
                }

                return [['name' => $args['query'] ?? 'POI', 'lat' => 35.0, 'lon' => 139.0, 'city' => '东京', 'country' => '日本']];
            }
        };

        $route = new class implements AgentTool
        {
            public function name(): string
            {
                return 'get_route';
            }

            public function schema(): array
            {
                return [];
            }

            public function run(array $args): mixed
            {
                return ['distance_km' => 450.2, 'duration_min' => 150, 'profile' => $args['profile'] ?? 'driving-car'];
            }
        };

        $fx = new class implements AgentTool
        {
            public function name(): string
            {
                return 'get_exchange_rate';
            }

            public function schema(): array
            {
                return [];
            }

            public function run(array $args): mixed
            {
                return ['base' => 'USD', 'rates' => ['CNY' => 7.15, 'JPY' => 156.3], 'as_of' => 'test'];
            }
        };

        return [
            'search_pois' => $poi,
            'get_route' => $route,
            'get_exchange_rate' => $fx,
            'submit_itinerary' => new SubmitItineraryTool(), // 用真实 submit，验证守卫/校验逻辑
        ];
    }

    /** 用假客户端 + 假工具直接构建一个 agent 并运行，返回持久化的 Trip。 */
    private function runAgent(array $script, array $structured, string $prompt = '规划一次旅行'): Trip
    {
        $agent = new TripPlannerAgent($this->fakeClient($script));

        $ref = new ReflectionProperty(TripPlannerAgent::class, 'tools');
        $ref->setAccessible(true);
        $ref->setValue($agent, $this->fakeTools());

        return $agent->fromPrompt($prompt, null, $structured)->run();
    }

    // 构造「东京-京都」多城 / USD 预算 / 3 日 / 每日预算拆分 的 LLM 脚本
    private function tokyoKyotoScript(): array
    {
        return [
            // 第 0 轮：模型并行“调用”三个工具取真实数据
            [
                'stop_reason' => 'tool_use',
                'content' => [
                    ['type' => 'text', 'text' => '我先查 POI、路线与汇率。'],
                    ['type' => 'tool_use', 'id' => 't1', 'name' => 'search_pois', 'input' => ['query' => '浅草寺 东京']],
                    ['type' => 'tool_use', 'id' => 't2', 'name' => 'search_pois', 'input' => ['query' => '伏见稻荷大社 京都']],
                    ['type' => 'tool_use', 'id' => 't3', 'name' => 'get_route', 'input' => ['start_lat' => 35.7148, 'start_lon' => 139.7967, 'end_lat' => 34.9671, 'end_lon' => 135.7727]],
                    ['type' => 'tool_use', 'id' => 't4', 'name' => 'get_exchange_rate', 'input' => ['base' => 'USD', 'symbols' => 'CNY,JPY']],
                ],
            ],
            // 第 1 轮：数据齐备，提交完整行程
            [
                'stop_reason' => 'tool_use',
                'content' => [
                    ['type' => 'text', 'text' => '数据齐备，提交行程。'],
                    ['type' => 'tool_use', 'id' => 's1', 'name' => 'submit_itinerary', 'input' => [
                        'trip_title' => '东京-京都双城文化美食之旅',
                        'currency' => 'USD',
                        'budget_total' => 3000,
                        'days' => [
                            [
                                'date' => '2026-10-01',
                                'day_budget' => 1000,
                                'items' => [
                                    ['type' => 'poi', 'title' => '浅草寺', 'start_at' => '09:00', 'duration_min' => 120, 'meta' => ['lat' => 35.7148, 'lon' => 139.7967, 'price' => 0, 'currency' => 'CNY', 'note' => '免费参观', 'booking_link' => '']],
                                    ['type' => 'meal', 'title' => '东京拉面午餐', 'start_at' => '12:00', 'duration_min' => 60, 'meta' => ['price' => 120, 'currency' => 'CNY', 'note' => '当地老店']],
                                    ['type' => 'poi', 'title' => '东京晴空塔', 'start_at' => '14:00', 'duration_min' => 90, 'meta' => ['lat' => 35.71, 'lon' => 139.81, 'price' => 30, 'currency' => 'USD']],
                                    ['type' => 'buffer', 'title' => '回酒店休息', 'start_at' => '19:00', 'duration_min' => 60],
                                ],
                            ],
                            [
                                'date' => '2026-10-02',
                                'day_budget' => 1000,
                                'items' => [
                                    ['type' => 'transit', 'title' => '新干线 东京→京都', 'start_at' => '08:00', 'duration_min' => 150, 'meta' => ['note' => '约450km/2.5h，汇率1USD=7.15CNY', 'price' => 13000, 'currency' => 'CNY']],
                                    ['type' => 'poi', 'title' => '伏见稻荷大社', 'start_at' => '14:00', 'duration_min' => 120, 'meta' => ['lat' => 34.9671, 'lon' => 135.7727, 'price' => 0, 'currency' => 'CNY']],
                                    ['type' => 'meal', 'title' => '京都怀石料理', 'start_at' => '18:00', 'duration_min' => 90, 'meta' => ['price' => 200, 'currency' => 'CNY']],
                                ],
                            ],
                            [
                                'date' => '2026-10-03',
                                'day_budget' => 1000,
                                'items' => [
                                    ['type' => 'poi', 'title' => '岚山竹林', 'start_at' => '10:00', 'duration_min' => 180, 'meta' => ['lat' => 35.0094, 'lon' => 135.6643, 'price' => 0, 'currency' => 'CNY']],
                                    ['type' => 'hotel', 'title' => '京都住宿', 'start_at' => '21:00', 'duration_min' => 0, 'meta' => ['price' => 150, 'currency' => 'USD']],
                                ],
                            ],
                        ],
                    ]],
                ],
            ],
        ];
    }

    private function tokyoKyotoStructured(): array
    {
        return [
            'origin' => '上海',
            'destination' => '东京/京都',
            'start_date' => '2026-10-01',
            'end_date' => '2026-10-03',
            'budget' => 3000.0,
            'travelers' => 2,
            'pace' => 'balanced',
            'dietary' => '不吃牛肉',
            'preferences' => ['美食', '历史文化'],
        ];
    }

    // ===== 测试 A：完整多城 / 多币种 / 多日行程 =====
    public function test_complex_multicity_multicurrency_plan(): void
    {
        $trip = $this->runAgent($this->tokyoKyotoScript(), $this->tokyoKyotoStructured());

        // 基础字段
        $this->assertSame('东京-京都双城文化美食之旅', $trip->title);
        $this->assertSame('上海', $trip->origin);
        $this->assertSame('东京/京都', $trip->destination);
        $this->assertSame('2026-10-01', $trip->start_date->format('Y-m-d'));
        $this->assertSame('2026-10-03', $trip->end_date->format('Y-m-d'));
        $this->assertSame('USD', $trip->currency);
        $this->assertEqualsWithDelta(3000.0, (float) $trip->budget_total, 0.01);
        $this->assertSame('draft', $trip->status);

        // 结构化约束（含偏好标签）原样保存
        $this->assertSame(['美食', '历史文化'], $trip->constraints['preferences']);
        $this->assertSame('balanced', $trip->constraints['pace']);
        $this->assertSame('不吃牛肉', $trip->constraints['dietary']);

        // 多日 + 每日预算拆分
        $this->assertCount(3, $trip->days);
        foreach ($trip->days as $day) {
            $this->assertEqualsWithDelta(1000.0, (float) $day->day_budget, 0.01);
        }

        // POI 真实坐标来自工具（浅草寺 / 伏见稻荷 / 岚山）
        $items = $trip->days->flatMap(fn (ItineraryDay $d) => $d->items);
        $this->assertCount(9, $items);

        $asakusa = $items->firstWhere('title', '浅草寺');
        $this->assertNotNull($asakusa);
        $this->assertEqualsWithDelta(35.7148, $asakusa->meta['lat'], 0.0001);
        $this->assertEqualsWithDelta(139.7967, $asakusa->meta['lon'], 0.0001);

        // 多币种：存在以 USD 计价的项目（晴空塔、京都住宿）
        $usdItems = $items->filter(fn ($i) => ($i->meta['currency'] ?? null) === 'USD');
        $this->assertGreaterThanOrEqual(2, $usdItems->count());

        // 带时间的项目 start_at 非空
        $this->assertGreaterThanOrEqual(8, $items->whereNotNull('start_at')->count());
    }

    // ===== 测试 B：submit 守卫——空 days 必须被拒绝，不能生成退化行程 =====
    public function test_submit_guard_rejects_empty_days(): void
    {
        $script = [
            // 第 0 轮：模型错误地提交了空 days
            [
                'stop_reason' => 'tool_use',
                'content' => [
                    ['type' => 'tool_use', 'id' => 'bad', 'name' => 'submit_itinerary', 'input' => [
                        'trip_title' => '退化行程（应被拒绝）',
                        'days' => [],
                    ]],
                ],
            ],
            // 第 1 轮：纠正后提交有效行程
            [
                'stop_reason' => 'tool_use',
                'content' => [
                    ['type' => 'tool_use', 'id' => 'ok', 'name' => 'submit_itinerary', 'input' => [
                        'trip_title' => '有效行程',
                        'currency' => 'CNY',
                        'budget_total' => 500,
                        'days' => [['date' => '2026-11-01', 'items' => [['type' => 'poi', 'title' => 'A', 'meta' => []]]]],
                    ]],
                ],
            ],
        ];

        $trip = $this->runAgent($script, [
            'destination' => '成都',
            'start_date' => '2026-11-01',
            'end_date' => '2026-11-01',
        ]);

        // 守卫生效：最终只生成 1 个有效行程，且含 1 天（而非 0 天的退化行程）
        $this->assertCount(1, Trip::all());
        $this->assertSame('有效行程', $trip->title);
        $this->assertCount(1, $trip->days);
    }

    // ===== 测试 B2：submit 守卫——缺预算必须被拒绝（PRD §9 预算必返回）=====
    public function test_submit_guard_rejects_missing_budget(): void
    {
        $script = [
            // 第 0 轮：模型漏了 budget_total
            [
                'stop_reason' => 'tool_use',
                'content' => [
                    ['type' => 'tool_use', 'id' => 'bad', 'name' => 'submit_itinerary', 'input' => [
                        'trip_title' => '无预算行程（应被拒绝）',
                        'days' => [['date' => '2026-11-01', 'items' => [['type' => 'poi', 'title' => 'A']]]],
                    ]],
                ],
            ],
            // 第 1 轮：补上 budget_total 后提交有效行程
            [
                'stop_reason' => 'tool_use',
                'content' => [
                    ['type' => 'tool_use', 'id' => 'ok', 'name' => 'submit_itinerary', 'input' => [
                        'trip_title' => '有效行程',
                        'currency' => 'CNY',
                        'budget_total' => 500,
                        'days' => [['date' => '2026-11-01', 'items' => [['type' => 'poi', 'title' => 'A', 'meta' => []]]]],
                    ]],
                ],
            ],
        ];

        $trip = $this->runAgent($script, [
            'destination' => '成都',
            'start_date' => '2026-11-01',
            'end_date' => '2026-11-01',
        ]);

        $this->assertCount(1, Trip::all());
        $this->assertSame('有效行程', $trip->title);
        $this->assertEqualsWithDelta(500.0, (float) $trip->budget_total, 0.01);
    }

    // ===== 测试 C：异步队列任务状态流转（P1）=====
    public function test_async_job_marks_run_success(): void
    {
        // 把假 agent 注入容器，使 GenerateTripJob -> PlanRunner -> agent 走假路径
        $client = $this->fakeClient($this->tokyoKyotoScript());
        $this->app->singleton(LlmClient::class, fn () => $client);
        $this->app->singleton(TripPlannerAgent::class, function () use ($client) {
            $agent = new TripPlannerAgent($client);
            $ref = new ReflectionProperty(TripPlannerAgent::class, 'tools');
            $ref->setAccessible(true);
            $ref->setValue($agent, $this->fakeTools());

            return $agent;
        });

        $run = PlannerRun::create(['provider' => 'deepseek', 'status' => 'generating']);

        // QUEUE_CONNECTION=sync：dispatch 立即同步执行 handle()
        GenerateTripJob::dispatch($run->id, '规划东京京都', $this->tokyoKyotoStructured());

        $run->refresh();
        $this->assertSame('success', $run->status);
        $this->assertNotNull($run->trip_id);
        $this->assertNotNull($run->latency_ms);
        $this->assertTrue(Trip::where('id', $run->trip_id)->exists());
    }

    // ===== 测试 D：.ics 与 .txt 导出 =====
    public function test_exports_ics_and_txt(): void
    {
        $trip = $this->runAgent($this->tokyoKyotoScript(), $this->tokyoKyotoStructured());

        // .ics
        $ics = $this->get("/trips/{$trip->id}/export.ics");
        $ics->assertStatus(200);
        $this->assertStringContainsString('text/calendar', (string) $ics->headers->get('Content-Type'));
        $ics->assertSee('BEGIN:VCALENDAR');
        $ics->assertSee('BEGIN:VEVENT');
        $ics->assertSee('DTSTART');
        // 导出后状态变为 exported（P1 修复的 CHECK 约束）
        $this->assertSame('exported', $trip->fresh()->status);
        // 文件名带 YY-MM-dd 日期标签（首日为 2026-10-01 -> 26-10-01）
        $this->assertStringContainsString(
            'wayfarer-trip-'.$trip->id.'-26-10-01.ics',
            (string) $ics->headers->get('Content-Disposition')
        );

        // .txt
        $txt = $this->get("/trips/{$trip->id}/export.txt");
        $txt->assertStatus(200);
        $this->assertStringContainsString('text/plain', (string) $txt->headers->get('Content-Type'));
        $txt->assertSee('东京-京都双城文化美食之旅');
        $txt->assertSee('当日预算');
        $txt->assertSee('剩余预算');
    }
}
