# Wayfarer 部署指南（Laravel → Zeabur）

本指南对应教程「智能旅游规划 Agent 平台」的**上线交付**要求：把 Wayfarer 部署成可公开访问的演示站点。
技术栈按本项目实际选型：**Laravel 11 + Livewire 3 + SQLite**（非 PRD 推荐的 Next.js，已在 README 说明偏离理由）。

---

## 0. 部署前自检（已在本机验证）

| 检查项 | 结果 |
|---|---|
| `npm run build` 生产资产 | ✅ `public/build/` 已生成（CSS 44KB / JS 46KB） |
| `.env` 已被 gitignore | ✅ 真实 API Key 不会进仓库 |
| `storage/` / `bootstrap/cache/` 可写 | ✅ |
| 路由完整（8 页 + 导出） | ✅ `/` `/login` `/register` `/planner` `/history` `/trips/{id}` `/admin` `/admin/runs` |
| 队列驱动 | `sync`（单进程，无需 `queue:work`） |

---

## 1. 推送到 GitHub

```bash
git add -A
git commit -m "feat: deploy-ready Wayfarer (nixpacks + SQLite volume)"
git push origin main
```

> 仓库里已包含 `nixpacks.toml`、`DEPLOYMENT.md`、`PRD.md`（交付物之一）。
> **不要**提交 `.env`（已被忽略）。

---

## 2. 在 Zeabur 创建项目

1. 打开 [Zeabur](https://zeabur.com) → 用 GitHub 登录。
2. **Create Project** → **Deploy Service** → 选择本仓库。
3. Zeabur 会自动识别为 **PHP** 项目，并按 `nixpacks.toml` 执行构建。

---

## 3. 配置持久卷（SQLite 关键）

容器文件系统是**临时**的，重启/重新部署会清空数据库。必须把 SQLite 放在持久卷上：

- 在 Service 设置里添加 **Volume**：
  - **Mount Path**: `/data`
  - （Zeabur 会自动保证 `/data` 在重启后保留）
- 数据库文件将落在 `/data/database.sqlite`。

---

## 4. 设置环境变量

在 Zeabur Service 的 **Environment Variables** 中填入：

| 变量 | 值 | 说明 |
|---|---|---|
| `APP_ENV` | `production` | |
| `APP_DEBUG` | `false` | 生产必须关 |
| `APP_KEY` | *(生成)* | 见下方命令 |
| `APP_URL` | `https://<你的zeabur域名>` | 部署后回填 |
| `APP_NAME` | `Wayfarer` | |
| `DB_CONNECTION` | `sqlite` | |
| `DB_DATABASE` | `/data/database.sqlite` | 指向持久卷 |
| `QUEUE_CONNECTION` | `sync` | 单进程，无需 worker |
| `CACHE_STORE` | `database` | 用 SQLite 表 |
| `SESSION_DRIVER` | `database` | 用 SQLite 表 |
| `LLM_PROVIDER` | `deepseek` | |
| `DEEPSEEK_API_KEY` | `sk-...` | **必填**，从本地 `.env` 复制，设为 Secret |
| `DEEPSEEK_MODEL` | `deepseek-chat` | 支持 function calling |
| `DEEPSEEK_BASE_URL` | `https://api.deepseek.com` | |
| `POI_BASE_URL` | `https://photon.komoot.io/api` | 免费 POI，无需 key |
| `FX_BASE_URL` | `https://open.er-api.com/v6` | 免费汇率，无需 key |
| `OPENROUTESERVICE_API_KEY` | *(留空)* | 留空则用 stub 路线 |
| `ITINERARY_TIMEZONE` | `Asia/Shanghai` | ICS 导出时区 |
| `NOMINATIM_USER_AGENT` | `wayfarer/0.1 (contact: you@example.com)` | |

生成 `APP_KEY`（本地执行，把输出填到上面）：

```bash
php artisan key:generate --show
```

> ⚠️ 本地沙箱曾因出口代理拦截 DeepSeek 调用（见项目记忆）。**部署到 Zeabur 后走真实网络，该问题自动消失**，无需 `CURLOPT_NOPROXY`。

---

## 5. 数据库迁移（Deploy Command）

在 Zeabur Service 设置 **Deploy Command**（每次部署后执行）：

```bash
php artisan migrate --force
```

这会在 `/data/database.sqlite` 上建好全部表（含 sessions / cache / jobs / trips 等）。

---

## 6. 部署 & 验证

1. 触发部署（push 或手动 Redeploy）。
2. 部署完成后 Zeabur 给一个 `*.zeabur.app` 域名。
3. 把该域名填回 `APP_URL` 并保存（触发重建）。
4. 浏览器打开，验证闭环：
   - [ ] 首页 `/` 正常渲染
   - [ ] 注册 `/register` → 第一个用户自动成为 admin
   - [ ] 规划 `/planner` → 输入城市/天数 → 生成行程（约 20–40s）
   - [ ] 历史 `/history` 出现该行程
   - [ ] 详情页 `/trips/{id}` → 导出 `.ics` / `.txt` 可下载
   - [ ] 管理后台 `/admin` 显示热门目的地 + 任务成功率

---

## 7. （可选）改用 MySQL 而非 SQLite

若担心 SQLite 并发/持久性，可在 Zeabur 加一个 **MySQL** 服务，然后：

- `DB_CONNECTION=mysql`
- `DB_HOST` / `DB_PORT` / `DB_DATABASE` / `DB_USERNAME` / `DB_PASSWORD` 用 Zeabur 注入的值
- Deploy Command 仍为 `php artisan migrate --force`

SQLite + 持久卷对教程演示已足够，且零额外成本。

---

## 8. 交付物清单（教程要求）

- [x] 线上演示链接（本节产出）
- [x] `PRD.md`（仓库根目录）
- [ ] 核心页面截图：`/planner`、`/trips/{id}`、`/history`、`/admin` 各一张
- [ ] 60 秒演示视频：输入 → 生成 → 保存 → 历史 → 重生成 闭环

> 截图与视频为独立任务，部署完成后即可录制。
