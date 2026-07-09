# Wayfarer — 旅行规划 Agent 产品与技术方案设计

> 产品名：**Wayfarer**（旅人）· 一期代号 Phase 0
> 技术栈：Laravel 11 + Livewire 3 + FluxUI + Alpine.js（随 Livewire 捆绑）+ Three.js（沉浸式地图/背景）
> 文档状态：MVP 设计稿 v1 · 2026-07-08

---

## 1. 产品定位

**价值主张（一句话）**
把"想法 → 行程 → 预订 → 进日历"做成一条零摩擦闭环：用户用自然语言或表单描述需求，Agent 在几秒内产出可调整、可预订、可直接写进日历的行程，而不是一篇需要自己再加工的攻略。

**目标用户**
- 核心： frequent leisure travelers（一年 2–4 次出游、厌恶做攻略、预算敏感但不想将就）
- 延伸： 小团队团建 / 家庭出游的"组织者"

**核心差异化（为什么不是另一个攻略生成器）**
| 普通攻略工具 | 本 Agent |
|---|---|
| 输出一篇文章 | 输出结构化行程卡片（时间线 + 地图 + 预算条） |
| 不接真实数据 | 调用真实航班/酒店/POI 接口 |
| 用户自己订 | 生成**预订深链**，一键跳转下单 |
| 散落各处 | 一键导出 `.ics` 进用户日历 |

---

## 2. 用户旅程与闭环

```
[1 需求输入] 自然语言 / 结构化表单
      │  (日期、预算、人数、目的地、节奏、忌口)
      ▼
[2 意图解析]  LLM 抽取结构化约束  ──► preferences 表
      ▼
[3 工具调用]  并行调用 日历/航班/酒店/POI/路线/汇率
      ▼
[4 规划引擎]  LLM + 约束求解 生成逐日行程草稿
      ▼
[5 人机协同]  用户拖拽/点选调整（地图就近、预算重分配）
      ▼
[6 锁定导出]  生成 .ics + 预订深链 + 预算汇总
```

关键交互节点：**第 5 步的"可编辑性"是体验核心**——行程不是一次性黑盒，而是用户能像搭积木一样改的活对象。

---

## 3. 技术架构总览

```
┌─────────────────────────────────────────────┐
│  表现层  FluxUI + Alpine.js + Three.js (地图)  │  Livewire 驱动，无 SPA 构建
├─────────────────────────────────────────────┤
│  应用层  Laravel 11 (Controllers / Policies)  │  认证、权限、计费、导出
├─────────────────────────────────────────────┤
│  Agent 引擎  TripPlannerAgent                 │  LLM 编排 + 工具调度 + 状态机
├─────────────────────────────────────────────┤
│  工具层  Calendar / Flights / Hotels / POI /   │  适配器模式，MVP 用免费源
│          Route / Currency / BookingLink       │
├─────────────────────────────────────────────┤
│  数据层  MySQL + Redis(缓存/队列) + 向量库(可选) │
└─────────────────────────────────────────────┘
```

设计要点：Agent 引擎与 HTTP 层解耦——`TripPlannerAgent` 是一个可被 Livewire 组件、`artisan` 命令、甚至将来 API 复用的领域服务，不依赖 Web 上下文。

---

## 4. 数据模型（Laravel Migrations 摘要）

```php
// trips
Schema::create('trips', function (Blueprint $t) {
    $t->id();
    $t->foreignId('user_id');
    $t->string('title');
    $t->json('constraints');      // 解析后的结构化需求
    $t->enum('status', ['draft','reviewing','locked']);
    $t->decimal('budget_total', 10, 2)->nullable();
    $t->timestamps();
});

// itinerary_days
Schema::create('itinerary_days', function (Blueprint $t) {
    $t->id();
    $t->foreignId('trip_id');
    $t->unsignedTinyInteger('day_index');
    $t->date('date');
    $t->timestamps();
});

// itinerary_items  (行程中可拖拽的最小单元)
Schema::create('itinerary_items', function (Blueprint $t) {
    $t->id();
    $t->foreignId('day_id');
    $t->string('type');           // flight|hotel|poi|transit|meal|buffer
    $t->string('title');
    $t->json('meta');             // 经纬度、价格、预订链接、时长
    $t->time('start_at')->nullable();
    $t->unsignedInteger('duration_min')->nullable();
    $t->unsignedInteger('sort_order');
    $t->timestamps();
});

// user_preferences  (长期记忆，跨行程复用)
Schema::create('user_preferences', function (Blueprint $t) {
    $t->id();
    $t->foreignId('user_id');
    $t->json('likes');            // 博物馆/徒步/美食...
    $t->json('dislikes');         // 红眼航班/排队...
    $t->string('pace')->default('balanced');
    $t->timestamps();
});
```

---

## 5. Agent 引擎设计

### 5.1 意图解析（Livewire → 领域服务）
```php
class PlanTrip extends Component
{
    public string $prompt = '';
    public ?Trip $trip = null;

    public function submit()
    {
        $this->trip = app(TripPlannerAgent::class)
            ->fromPrompt($this->prompt, auth()->user())
            ->run();                       // 返回 status=draft 的 Trip
        $this->dispatch('trip:created', $this->trip->id);
    }
}
```

### 5.2 工具定义（适配器模式，MVP 用免费源）
```php
interface AgentTool {
    public function name(): string;
    public function schema(): array;       // JSON Schema，喂给 LLM function calling
    public function run(array $args): mixed;
}

// 示例：POI 搜索（MVP 用 Nominatim，免费无需 key）
class PoiSearchTool implements AgentTool {
    public function name(): string { return 'search_pois'; }
    public function run(array $args): array {
        $q = http_build_query(['q'=>$args['query'],'format'=>'json','limit'=>8]);
        $data = Http::withHeader('User-Agent','travel-agent/1.0')
                    ->get("https://nominatim.openstreetmap.org/search?$q")->json();
        return collect($data)->map(fn($p)=>[
            'name'=>$p['display_name'],'lat'=>$p['lat'],'lon'=>$p['lon']
        ])->all();
    }
}
```

### 5.3 规划循环（状态机）
`draft → reviewing（用户编辑） → locked（导出）`
- 每轮用户修改都写回 `itinerary_items`，Agent 仅做**增量重排**（就近、避冲突），不整段重写，保证编辑可预测。
- 预算超支时主动高亮超项并建议替代（调用 CurrencyTool 实时换算）。

### 5.4 Prompt 策略
- System prompt 固化"规划原则"：每日 ≤ 3 个主活动 + 留白缓冲；同区就近；交通衔接留 ≥ 30min；预算按 机票40%/住宿35%/活动15%/餐饮10% 初始分配。
- 用户偏好从 `user_preferences` 注入，实现"越用越懂你"。

---

## 6. 工具集成路线图（MVP → 生产）

| 能力 | MVP（免费/试用） | 生产（商业） |
|---|---|---|
| 地理/POI | Nominatim (OSM) | Google Places / Amadeus |
| 航班 | Amadeus Self-Service 试用档 | Amadeus / Skyscanner API |
| 酒店 | OSM + 静态样本 | Booking.com / Agoda Affiliate |
| 路线 | OpenRouteService (免费档) | Mapbox Directions |
| 汇率 | exchangerate.host | 同左（稳定即可） |
| 日历 | 导出 `.ics` | 直连 Google/飞书日历 OAuth |
| 预订 | 深链跳官网 | Affiliate 深链（可变现） |

---

## 7. 前端：高级感 UX（FluxUI + Three.js）

**强制项**：浅色/深色/跟随系统三态切换（主题色取自品牌规范），切换过渡平滑瞬时。
**氛围项**：Hero 区用 Three.js 轻量粒子/地球弧线背景；行程地图用 Leaflet/MapLibre（性能优先，不强行 WebGL）。

```html
<!-- 行程卡片：玻璃拟态 + 磁吸 hover -->
<flux:card class="luxury-glass magnetic" wire:sortable...>
  <flux:heading size="lg">{{ $item->title }}</flux:heading>
  <flux:text class="opacity-80">{{ $item->meta['price'] ?? '—' }}</flux:text>
</flux:card>

<style>
.luxury-glass{
  background:rgba(255,255,255,.05);
  backdrop-filter:blur(30px) saturate(200%);
  border:1px solid rgba(255,255,255,.1);
  border-radius:20px;
}
.magnetic{ transition:transform .3s cubic-bezier(.16,1,.3,1); }
.magnetic:hover{ transform:scale(1.04) translateY(-2px); }
</style>
```

**关键组件**：可拖拽时间线（`wire:sortable`）、预算进度条（`flux:progress`）、地图侧栏联动高亮、主题切换器（`flux:theme` 或自建 Alpine 切换 + localStorage）。

---

## 8. MVP 范围与路线图

- **Phase 0（闭环跑通，1–2 周）**：表单/自然语言输入 → Agent 生成草稿 → 时间线展示 → 导出 `.ics`。数据源用免费接口 + 静态样本。
- **Phase 1（可编辑）**：拖拽重排、预算实时重算、POI 地图展示。
- **Phase 2（真实预订）**：接入 Amadeus/酒店 Affiliate，生成可点击预订深链。
- **Phase 3（粘性）**：用户偏好长期记忆、日历 OAuth 直连、分享/协作。

**明确不做（MVP 阶段）**：实时机票价格监控、社交/UGC、多 Agent 协作、离线包。

---

## 9. 风险与取舍

- **LLM 幻觉行程**：所有时间/价格/链接必须来自工具返回，LLM 只做编排，不编造事实。
- **免费接口限速**：Nominatim 1 req/s、OpenRouteService 限每日额度——用 Redis 缓存 + 队列削峰。
- **预订闭环合规**：Affiliate 深链需遵守各平台条款，避免"代订"资质风险，定位为"跳转预订"。
- **性能**：Agent 多工具并行调用，单次规划目标 < 8s（流式输出中间进度提升体感）。

---

> 下一步建议：确认后我可直接进入 Phase 0，先产出 Laravel 项目骨架 + 一个能"输入→生成草稿→导出 .ics"的最小可跑版本。
