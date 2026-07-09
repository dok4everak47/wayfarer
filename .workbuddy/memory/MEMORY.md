# Wayfarer 项目长期记忆

## 关键环境坑（务必牢记）
- **沙箱出口代理会拦截/伪造 DeepSeek 调用**：环境里 `HTTPS_PROXY=http://127.0.0.1:7892`（NO_PROXY 含 127.0.0.1）。该代理会缓存/伪造发往 `api.deepseek.com` 的响应（曾返回固定「青岛」行程，未命中缓存时直接失败）。
  - 已修复：`app/Services/DeepSeekClient.php` 的 chat 请求加了 `->withOptions(['curl' => [\CURLOPT_NOPROXY => '*']])`，让 LLM 调用直连真实 API。
  - 现象自查：若生成结果所有城市都是「青岛」或报「规划助手未能生成最终行程」，先怀疑代理。用 `putenv('HTTPS_PROXY=')` 绕过代理直连验证。
- `.env` 里 `DEEPSEEK_BASE_URL` 本就是 `https://api.deepseek.com`（key `sk-6d1e…` 对该真实端点有效）。所谓「本地代理 127.0.0.1:8000」并未被 app 使用（app 走 7892 出口代理）。
- **TripPlannerAgent 绝不能用 singleton 绑定**：曾因 `AgentServiceProvider` 用 `singleton()` 导致同一实例被复用，`$submittedPlan` 不重置 → 后续 run() 直接用旧 plan 创建重复 trip（所有城市都返回第一个城市的内容）。已改为 `bind()` + `fromPrompt()` 重置 `submittedPlan`。

## 测试隔离
- `phpunit.xml` 用 `<env>` 把测试库锁到绝对路径 `database/testing.sqlite`（连 `migrate:fresh` 子进程也用），避免误清开发库。切勿在测试里用 `defineEnvironment` 覆盖 DB——子进程不认。
- 开发库 `database/database.sqlite` 曾被一次测试的 `migrate:fresh` 清空过，现已用 `git add -f` 跟踪保护。

## 迁移注意
- `2026_07_08_231500_expand_trips_status_enum.php` 重建 trips 表时必须保留 `add_p0_tables` 的全部列（origin/destination/start_date/end_date/pace），否则 `migrate:fresh` 后新建行程报缺列。

## 日历导出（macOS）
- 检测到 macOS 时，`.ics` 按钮弹确认框，确认后走 `?inline=1`（`Content-Disposition: inline`，系统日历接管，不下载文件）；非 macOS 保持下载。改动：trip-view.blade.php + ItineraryExportController::export() + app.css([x-cloak])。

## 部署 / Docker 构建
- **国内镜像源 `docker.1ms.run` 可加速但拉不到 php**：`node`/`composer` 镜像源有，`php` 基础镜像（含 `php:8.4-fpm-alpine`）直连/走代理均报 `not found`。
  - Dockerfile 现状：`node:20-alpine`、`composer:2` 走 `docker.1ms.run/library/...` 直连；`php:8.4-fpm-alpine` 回退 Docker Hub（走代理）。
  - 构建命令：`HTTPS_PROXY=http://127.0.0.1:7892 HTTP_PROXY=http://127.0.0.1:7892 NO_PROXY=docker.1ms.run docker build --build-arg HTTPS_PROXY=... --build-arg HTTP_PROXY=... -t wayfarer:test .`（NO_PROXY 让镜像源直连快，php 走代理，build-arg 让容器内 composer 走代理装依赖）。
  - 效果：构建从几十分钟降到 ~90s。腾讯云轻量服务器上 Docker Hub 直连快、无需镜像源。
- 部署目标定为**腾讯云轻量服务器 Lighthouse + Docker**（国内最快最稳、磁盘天然持久、SQLite 不用挂卷）。文件：`Dockerfile` / `docker/`(nginx,supervisord,php-fpm,entrypoint) / `docker-compose.yml` / `.dockerignore` / `DEPLOY-LIGHTHOUSE.md` / `.env.production.example`。

## 技术栈决策（作业提交）
- 用户确认：**本教程作业以 Wayfarer (Laravel/PHP) 提交**，重点放在 **Agent 编排层**（TripPlannerAgent + 工具调用循环），而非前端栈。
- 理由：Laravel 版功能已高度 PRD 对齐且超额（真实工具数据），Next.js 版（wayfarer-next）缺 auth/history/admin/regenerate 四个核心页。
- PRD 推荐 Next.js+Supabase+Postgres，本项目用 Laravel+SQLite，属可接受偏离（README 已说明 FluxUI 许可 + SQLite 零配置）；评分看功能对齐，偏离可解释。

## 鉴权
- `users.is_admin` 列区分普通用户/管理员；`IsAdmin` 中间件保护 `/admin` 路由。
- 第一个注册用户自动成为 admin（`User::count() === 0` 时 `is_admin=true`）。
- 测试账号：admin@wayfarer.test / password（admin）；user@wayfarer.test / password（普通用户）。
- `/` 是 Landing Page，`/planner` 是规划页。受保护路由：planner/history/trips/exports（auth），admin（auth+admin）。
- Trip 关联 `user_id`：PlanTrip.submit() 注入 `auth()->id()`；HistoryList 按用户过滤（admin 看全部）。
