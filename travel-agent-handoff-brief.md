# Wayfarer — 交给编码 Agent 的交接简报

> 用途：把这份文档 + `travel-agent-design.md` 一起发给实现 Agent（如 Claude），即可开工。
> 版本：Phase 0 最小可跑闭环 · 2026-07-08

---

## 0. 一句话目标

用 Laravel 11 + Livewire 3 + FluxUI 搭一个 Wayfarer（旅行规划 Agent）的 MVP：用户输入自然语言/表单需求 → Agent 生成结构化行程草稿 → 可导出 `.ics` 进日历。本期**不接真实付费 API**，用免费源跑通闭环。

---

## 1. 可直接粘贴给 Claude 的任务提示（复制下面整段）

```
我要你用 Laravel 11 + Livewire 3 + FluxUI 实现 Wayfarer（旅行规划 Agent）的 MVP（Phase 0）。

完整设计文档见同目录的 travel-agent-design.md，请先读完再动手。本期只做 Phase 0：
1. 脚手架：Laravel 11 + Livewire 3 + FluxUI，数据库用 SQLite，前端资源用 Vite。
2. 输入：一个页面，支持自然语言文本框 + 结构化表单（目的地、起止日期、预算、人数、节奏）。
3. Agent 引擎：一个与 HTTP 解耦的领域服务 TripPlannerAgent，调用 LLM（Anthropic API，用 tool/function calling）解析需求并生成逐日行程草稿。
4. 工具层：实现适配器模式的工具，MVP 用免费源——POI 用 Nominatim（无需 key，但请求必须带 User-Agent 头且限速 1 req/s）；路线可用 OpenRouteService（需要免费 key）或先打桩；汇率用 exchangerate.host。
5. 数据模型：trips / itinerary_days / itinerary_items / user_preferences（详见设计文档第 4 节迁移摘要）。
6. 展示：用 FluxUI 卡片渲染逐日时间线，强制实现 浅色/深色/跟随系统 三态主题切换（localStorage 持久化，过渡平滑）。
7. 导出：一键导出 .ics 日历文件（包含所有行程项的时间与地点）。

硬性约束：
- LLM 只做编排，时间/价格/链接必须来自工具真实返回，禁止编造。
- 免费接口必须加缓存（Redis 或文件缓存）与限速，避免被封。
- 代码干净、可运行；完成后给我 `php artisan serve` 能跑起来的步骤。
- 不要做 Phase 1+ 的拖拽编辑、真实预订深链、日历 OAuth（本期不做）。
```

---

## 2. 环境与技术 prerequisite（Claude 会自动装，但你本地要能跑）

| 项目 | 要求 |
|---|---|
| PHP | 8.2+（Laravel 11 要求） |
| Composer | 最新版 |
| Node / npm | 20+（Vite 构建 FluxUI 资源） |
| 数据库 | SQLite（MVP，零配置） |
| LLM | Anthropic API key（见第 3 节） |
| Git | 用于初始化仓库 |

---

## 3. 你需要提前准备并交给 Claude 的密钥/账号

1. **Anthropic API key**（必填）— Agent 的"大脑"，用于意图解析与行程编排（function calling）。
2. **FluxUI 许可 key**（必填，免费档即可）— `composer require livewire/flux` 后需在 `config/flux.php` 填 key，注册地址 fluxui.dev。
3. **OpenRouteService key**（可选）— 免费档够用；MVP 阶段若嫌麻烦可让 Claude 先把路线工具打桩。
4. **Amadeus / 酒店 Affiliate key**（本期**不需要**）— Phase 2 真实预订才用，Phase 0 用静态样本即可。

> 提示：把 key 放进 `.env`，不要硬编码进代码，也别提交到 Git。

---

## 4. Phase 0 验收标准（Claude 交付时你照着核对）

- [ ] `php artisan serve` 能启动，首页能打开
- [ ] 输入一段需求（如"8月去东京，5天，预算1万，两个人，喜欢美食和博物馆"）→ 几秒内生成逐日草稿
- [ ] 草稿用 FluxUI 卡片展示，含日期、活动、时间线
- [ ] 浅/深/系统三态主题切换生效且持久化
- [ ] 点"导出日历"能下载 `.ics`，导入日历app后事件正确
- [ ] 没有把不存在的价格/航班写进结果（防幻觉）
- [ ] 代码仓干净，有简短 README 说明如何运行

---

## 5. 关键约束（务必让 Claude 遵守）

- **防幻觉**：所有事实性数据（时间、坐标、价格、链接）只能来自工具返回。
- **免费接口限速**：Nominatim 1 req/s、OpenRouteService 有日额度——必须缓存 + 队列/限速。
- **主题强制**：每个页面都要有三态切换，这是设计硬要求。
- **性能体感**：Agent 多工具并行，单次规划目标 < 8s，可流式输出进度。

---

## 6. 本期不做（避免范围蔓延）

拖拽编辑、预算实时重算、真实航班/酒店预订深链、日历 OAuth 直连、用户偏好长期记忆、社交/分享。这些在 Phase 1–3。

---

## 7. 附：交付物清单（Claude 应产出的文件）

- Laravel 项目（含 `composer.json` / `package.json`）
- `app/Services/TripPlannerAgent.php`（Agent 引擎）
- `app/Agent/Tools/*`（各工具适配器）
- 迁移文件（第 4 节四张表）
- Livewire 组件 + FluxUI blade 视图（输入页、行程展示页、主题切换）
- `.ics` 导出逻辑
- 简短 README（运行步骤）
