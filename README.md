# Wayfarer · 旅行规划助手（Phase 0）

用一句话生成一份**真实、可加入日历**的旅行行程。

Wayfarer 是一个基于 LLM 工具调用的旅行规划 Agent：它只负责编排协调，**所有地点坐标、路线时长、汇率均来自真实工具数据**，绝不编造。Phase 0 是最小可运行闭环——自然语言 / 结构化输入 → 真实数据编排 → 草稿行程 → 日历导出。

> 面向中国用户：界面、Agent 输出与日历内容均为中文，默认货币为人民币（CNY）。

---

## 技术栈

- **Laravel 11** + **Livewire 3**（无需页面刷新的交互）
- **Tailwind CSS** + **Alpine.js**（玻璃拟态 UI + 三态主题切换）
- **Vite**（资源构建）
- **SQLite**（零配置本地数据库）
- **DeepSeek API**（OpenAI 兼容，工具调用循环；可一键切回 Anthropic）

> 说明：CLAUDE.md 原指定 FluxUI，但 FluxUI 需商业许可 key 才能安装，无法在本环境验证。Phase 0 改用 Tailwind + Alpine 实现同等界面质感（玻璃拟态、三态主题），零商业依赖、随处可跑。FluxUI 可作为后续升级项。

---

## Phase 0 范围

### 已实现
- **数据模型**：`Trip` / `ItineraryDay` / `ItineraryItem` / `UserPreference`（`user_id` 可空，本期不做登录认证）。
- **Agent 引擎**（`TripPlannerAgent`，框架无关）：`fromPrompt()->run()` 工具调用循环，返回 `status=draft` 的行程；不触碰 `request()` / `auth()`；强制"真实工具数据唯一来源"。
- **LLM 客户端抽象**（`LlmClient` 接口）：默认 `DeepSeekClient`（OpenAI 兼容适配器，DeepSeek ↔ 归一化块格式双向转换）；`AnthropicClient` 作为可选实现。无认证 / 请求逻辑耦合进 Agent。
- **工具适配器**（`AgentTool` 接口）：
  - `PoiSearchTool` — Photon（Komoot，基于 OSM），无需 key，国内可达，返回真实经纬度（Nominatim 因 IP 封锁已弃用）。
  - `RouteTool` — OpenRouteService，key 可选（缺省时优雅降级为桩数据）。
  - `ExchangeRateTool` — open.er-api.com，带缓存。
  - `SubmitItineraryTool` — 结构化输出"接收器"。
  - 所有 key 均从 `.env` 读取，绝不硬编码。
- **Livewire 界面**：自然语言 + 结构化输入表单（含兴趣偏好多选标签）、玻璃拟态时间轴渲染、`.ics` / 文本 / 打印(PDF) 导出。
- **异步生成（P1）**：提交后立即返回，前端轮询 `planner_runs` 状态（生成中→成功/失败），不再同步阻塞 30–60 秒；长任务由 `queue:work` 在后台完成，`PlanRunner::execute()` 内 `set_time_limit(0)` + `ignore_user_abort(true)` 保证标签页关闭也能落库。
- **每日预算拆分（P1）**：`itinerary_days.day_budget` 列，LLM 可逐日覆盖，否则按总预算均分；时间轴每日头部展示「当日预算」。
- **独立行程详情页（P1）**：`GET /trips/{id}`（Livewire `TripView`，与规划页共用同一渲染），历史库「查看」直接跳转。
- **多格式导出（P1）**：`.ics` 日历（RFC 5545）、纯文本行程 `.txt`（中文，UTF-8 文件名 + 日期后缀）、「打印 / PDF」（浏览器 `window.print()` + 打印样式表，零依赖）。
- **兴趣偏好标签（P1）**：美食 / 历史文化 / 自然风光 / 购物 / 亲子 / 冒险 / 休闲 / 拍照打卡，可被多选并注入 Agent 提示词以定制行程。
- **产品闭环（P0 增量）**：规划 → 保存 → **历史库**（`/history`，可重新打开 / 按原条件**重新生成**）→ 详情页反馈；导出标记行程状态为「已导出」。
- **任务状态与可观测性**：每次规划写入 `planner_runs`（状态 待生成→生成中→成功/失败、耗时、错误信息），解锁失败重试与后台统计。
- **管理后台（演示，未鉴权）**：`/admin` 概览（任务总数 / 成功率 / 平均耗时 / 热门目的地 / 平均评分）；`/admin/runs` 失败任务排查 + 用户反馈列表。
- **用户反馈**：行程详情页 1–5 星评分 + 文字建议，存入 `trip_feedback`。
- **主题切换**：浅色 / 深色 / 跟随系统三态（Alpine + localStorage，无首屏闪烁，平滑过渡）。
- **中文本地化**：界面、Agent 系统提示词、日历标签、日期（"11月3日 周二"）、货币符号（¥）。

### 明确不在本期范围（Phase 0 不做）
- 拖拽编辑行程
- 预订深链接 / 第三方下单
- 日历 OAuth 同步
- 长期用户偏好记忆
- 社交 / 分享

---

## 快速开始

### 1. 环境要求
- PHP 8.2+（开发环境为 PHP 8.5）
- Composer
- Node.js + npm

### 2. 安装依赖
```bash
composer install
npm install
```
> 若网络受限（中国大陆），可配置代理：`export https_proxy=http://127.0.0.1:7892`

### 3. 配置环境变量
```bash
cp .env.example .env
php artisan key:generate
```
编辑 `.env`，填入必要的 key：
```env
# 必填：LLM 规划核心（默认 DeepSeek，OpenAI 兼容）
LLM_PROVIDER=deepseek
DEEPSEEK_API_KEY=sk-...           # deepseek-chat 支持函数调用
DEEPSEEK_MODEL=deepseek-chat

# 切回 Anthropic 时：LLM_PROVIDER=anthropic 并填 ANTHROPIC_API_KEY

# 可选：工具数据源（缺失时优雅降级）
OPENROUTESERVICE_API_KEY=     # 路线，缺省走桩数据
# POI 用 Photon（免费、国内可达），FX 用 open.er-api.com（免费），均无需 key
```
> 未配置 `DEEPSEEK_API_KEY` 时，界面会明确提示"未设置 LLM API Key"，不会静默失败。
> DeepSeek、Photon、open.er-api.com 在国内均可直连，无需代理。

### 4. 数据库迁移
```bash
touch database/database.sqlite
php artisan migrate
```

### 5. 构建前端资源
```bash
npm run build        # 生产构建
# 或开发模式：
npm run dev
```

### 6. 启动
```bash
php artisan serve
# 异步生成依赖队列 worker（另开一个终端常驻）：
php artisan queue:work --queue=default --tries=1 --timeout=600
```
打开 http://127.0.0.1:8000 ，用自然语言描述一次旅行（或填结构化字段 + 兴趣偏好），点击「生成行程」。生成在后台进行，页面显示「生成中」并自动刷新结果。

### 7. 导出日历
行程生成后，点击「导出日历（.ics）」即可下载，直接导入系统日历（Apple 日历 / Google 日历 / Outlook 均兼容）。

导出严格遵循 RFC 5545：
- 时间使用行程时区（`Asia/Shanghai`，由 `ITINERARY_TIMEZONE` 配置，带 `VTIMEZONE` 定义），不会把北京时间误当 UTC。
- 无具体时刻的条目（如自由活动）导出为全天事件，不再被静默丢弃。
- 文件名按 RFC 5987 带 UTF-8 中文名（如 `成都经典一日游 ｜ 宽窄巷子慢时光.ics`）并附 ASCII 回退。
- UID 稳定（`wayfarer-trip{id}-item{id}@wayfarer`），重复导入不会生成重复事件。

---

## 项目结构要点

```
app/
├── Agent/
│   └── Tools/
│       ├── AgentTool.php            # 工具接口
│       ├── PoiSearchTool.php        # Photon POI 搜索（OSM 数据，国内可达）
│       ├── RouteTool.php            # OpenRouteService 路线
│       ├── ExchangeRateTool.php     # 汇率
│       └── SubmitItineraryTool.php  # 结构化输出接收器
├── Services/
│   ├── LlmClient.php               # LLM 传输抽象接口
│   ├── DeepSeekClient.php          # DeepSeek（OpenAI 兼容）适配器，默认
│   ├── AnthropicClient.php         # Anthropic Messages API（可选实现）
│   ├── TripPlannerAgent.php         # 框架无关规划引擎
│   └── PlanRunner.php               # 包装 Agent 调用 + 写 planner_runs 日志
├── Jobs/
│   └── GenerateTripJob.php         # 队列任务：后台跑生成，UI 轮询其 run 状态
├── Livewire/
│   ├── PlanTrip.php                 # 输入表单 + 异步提交 + 偏好标签
│   ├── TripView.php                 # 行程展示 + 重新生成(异步) + 反馈（规划页与详情页共用）
│   ├── HistoryList.php              # /history 历史库
│   ├── AdminDashboard.php           # /admin 概览统计
│   └── AdminRuns.php                # /admin/runs 失败任务 + 反馈
├── Models/
│   ├── Trip.php / ItineraryDay.php / ItineraryItem.php
│   ├── PlannerRun.php               # 任务运行日志（状态/耗时/错误）
│   └── TripFeedback.php             # 用户反馈
└── Http/Controllers/ItineraryExportController.php  # .ics / .txt 导出
resources/views/livewire/plan-trip.blade.php        # 输入表单 + 异步进度 UI
resources/views/livewire/trip-view.blade.php        # 时间轴 + 每日预算 + 导出/打印 + 反馈
config/agent.php                     # Agent 配置（provider、key、限流、模型）
```

---

## 设计约束（来自 CLAUDE.md）

1. **真实数据唯一来源**：Agent 只编排，行程中每个经纬度 / 价格 / 链接必须来自工具响应，不得由 LLM 编造。
2. **框架无关核心**：`TripPlannerAgent` 不依赖请求 / 认证上下文，可独立测试。
3. **密钥外置**：所有 API key 走 `.env` + `config/agent.php`，源码中不出现明文。
4. **优雅降级**：缺 key 时给出明确提示而非崩溃。

---

## 验证记录

- `php artisan migrate` 通过
- `npm run build` 通过（CSS 28KB / JS 46KB）
- 首页 HTTP 200；`.ics` 导出返回合法 VEVENT（中文 SUMMARY）
- 无 API key 时 Agent 守卫正确触发
- **DeepSeek 端到端实测**：`fromPrompt()->run()` 完成 1 日成都行程规划，DeepSeek 正确调用 `search_pois`（Photon 返回真实坐标）→ `submit_itinerary`，持久化 10 个条目（景点 / 餐饮 / 交通 / 缓冲），全程中文输出
- 内置示例行程：DeepSeek 生成的「成都经典一日游」（trip id=5）
- **P0 闭环实测**：`/history` 列表 + 「重新生成」创建新行程并写入新 `planner_runs`；失败调用（错误 key）被捕获并记为 `failed` 且保留错误信息；`/admin` 成功率 / 热门目的地统计正确；`/admin/runs` 展示失败任务与用户反馈；行程详情页反馈写入 `trip_feedback`
- **P1 实测**：异步生成经 `queue:work` 完成（run #10 → Trip #13「青岛悠闲美食自然之旅」3 天、¥3000、每日预算 ¥1000/¥1200/¥800 均已落库）；`/trips/13` 独立详情页渲染每日预算徽章；`.txt` 导出返回中文纯文本（UTF-8 文件名 + 日期后缀）；`.ics` 导出 12 个 VEVENT 且 `status=exported`；偏好标签（美食/自然风光）注入提示词并影响行程。

---

## 切换 LLM 提供商

默认 DeepSeek。切回 Anthropic：在 `.env` 设 `LLM_PROVIDER=anthropic` 并填 `ANTHROPIC_API_KEY`，重启服务即可。`TripPlannerAgent` 依赖 `LlmClient` 接口，无需改动业务代码。

---

## 后续阶段预告（非本期）

认证体系、拖拽编辑、预订深链接、日历 OAuth、长期偏好记忆、社交分享。
