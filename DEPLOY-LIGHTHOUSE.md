# Wayfarer · 腾讯云轻量应用服务器 (Lighthouse) 部署指南

> 适用场景：人在国内，想要**国内访问快、成本低、运维少**的 Laravel 部署方案。
> 方案：Lighthouse（真·VM）+ Docker Compose，单容器同时跑 Nginx + PHP-FPM。
> SQLite 落在宿主机磁盘，天然持久，无需额外挂持久卷。

---

## 一、在 Lighthouse 上准备环境

1. 腾讯云控制台 → **轻量应用服务器** → 新建实例
   - 镜像：**Docker 基础镜像**（或系统镜像 Ubuntu 22.04，再 `curl -fsSL https://get.docker.com | sh`）
   - 套餐：最便宜的 2C2G 即可（¥60–100/年）
   - 防火墙：放通入站 **80** 端口（HTTPS 再放 443）
2. SSH 登录后确认 Docker 可用：
   ```bash
   docker --version && docker compose version
   ```

---

## 二、拉代码 + 准备环境变量

```bash
git clone https://github.com/dok4everak47/wayfarer.git
cd wayfarer
cp .env.production.example .env.production
```

编辑 `.env.production`，至少填两项：
- `APP_KEY` —— 在本机执行 `php artisan key:generate --show` 拿到（或本地已生成的那个）
- `DEEPSEEK_API_KEY` —— 没有它“规划”功能会失败
- `APP_URL` —— 改成 `http://<你的Lighthouse公网IP>`（有域名就填域名）

> ⚠️ `.env.production` 已被 `.gitignore` 忽略，不会随 git 提交，Key 安全。

---

## 三、一键启动

```bash
# 创建数据目录（SQLite + 运行时）
mkdir -p data

# 构建镜像并后台启动（首次构建会拉取基础镜像，约 1–3 分钟）
docker compose up -d --build
```

启动后容器会自动：生成配置缓存 → 运行迁移建表 → 拉起 Nginx + PHP-FPM。

验证：
```bash
# 看日志
docker compose logs -f

# 本机/浏览器访问
curl -sS -o /dev/null -w "%{http_code}\n" http://localhost
# 应返回 200
```

打开 `http://<你的Lighthouse公网IP>` 即可看到 Landing Page。

---

## 四、日常运维

| 操作 | 命令 |
|---|---|
| 更新代码后重建 | `git pull && docker compose up -d --build` |
| 看运行状态 | `docker compose ps` |
| 看实时日志 | `docker compose logs -f` |
| 进容器排错 | `docker compose exec wayfarer sh` |
| 停服 | `docker compose down` |
| 重启（保留数据） | `docker compose restart` |

数据在哪：`./data/database.sqlite`（行程/用户/反馈）和 `./data/storage`（session/缓存）。
只要 `data/` 目录还在，重建容器不会丢数据。

---

## 五、可选增强

- **域名 + HTTPS**：在 Lighthouse 防火墙放通 443，前面套一个 Nginx/Caddy 反代做 TLS，或直接在腾讯云申请免费证书。
- **自定义端口**：改 `docker-compose.yml` 的 `"80:80"` 为 `"8080:80"` 即可。
- **备案**：用国内服务器绑定自有域名必须 ICP 备案；用 IP 直接访问无需备案（交作业够用）。

---

## 与 Zeabur 方案的区别

| 维度 | Lighthouse (本方案) | Zeabur |
|---|---|---|
| 国内速度 | ⭐⭐⭐ 最快 | ⭐⭐ 偶尔抽 |
| SQLite 持久化 | 主机磁盘天然持久 | 需额外挂持久卷 `/data` |
| 成本 | ¥60/年起 | 免费额度小，超额按量 |
| 运维 | 一台 VM 自己管 | 平台托管 |
| 备案 | 绑域名需备案 | 同左 |

教程只要求“线上可访问链接”，两种方案都满足；本方案对国内用户更稳。
