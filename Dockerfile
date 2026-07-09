# (去掉 syntax 指令：避免从 Docker Hub 慢拉 buildkit 前端镜像，用 daemon 内置前端)

# ============================================================
# Stage 1 — 前端资产构建 (Vite)
# 注：基础镜像统一走国内镜像源 docker.1ms.run，拉取直连不走代理，
#     显著加速；容器内 npm/composer 仍用 HTTPS_PROXY 走代理装依赖。
# ============================================================
FROM docker.1ms.run/library/node:20-alpine AS frontend
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci
COPY . .
RUN npm run build

# ============================================================
# Stage 2 — 生产依赖 (Composer, 不含 dev)
# ============================================================
FROM docker.1ms.run/library/composer:2 AS composer
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --prefer-dist --no-scripts --no-interaction --no-autoloader
COPY . .
RUN composer dump-autoload --no-dev --optimize --classmap-authoritative --no-scripts

# ============================================================
# Stage 3 — 运行时 (PHP-FPM + Nginx + Supervisor)
# 注意：composer:2 按 PHP 8.4 解析依赖，部分包要求 >=8.4.1，
# 故运行时也用 8.4，避免 platform_check 报错。
# ============================================================
# php 基础镜像：docker.1ms.run 暂未提供 php，回退 Docker Hub（走代理，已验证可用）
FROM php:8.4-fpm-alpine AS runtime
ENV APP_ENV=production

# 系统依赖（带重试，扛住代理网络抖动）。
# 注意：php:8.3-fpm-alpine 已内置 pdo_sqlite/mbstring/tokenizer/xml/ctype/
# bcmath/opcache/zip/curl/pcntl，无需再 docker-php-ext-install（强行装 tokenizer
# 会因缺 Zend 源码编译失败）。只需补运行时 nginx+supervisor 与编译 intl 用的 icu-dev。
RUN apk add --no-cache nginx supervisor icu-dev \
    || apk add --no-cache nginx supervisor icu-dev

# 唯一需编译的扩展：intl（国际化，Laravel 推荐）
RUN docker-php-ext-install intl

# 复制生产依赖 + 应用代码
COPY --from=composer /app /var/www

# 复制已构建的前端资产
COPY --from=frontend /app/public/build /var/www/public/build

# 配置文件
COPY docker/nginx.conf /etc/nginx/http.d/default.conf
COPY docker/supervisord.conf /etc/supervisor/conf.d/supervisord.conf
COPY docker/php-fpm-www.conf /usr/local/etc/php-fpm.d/zz-www.conf
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

# 权限：运行时可写目录交给 www-data
RUN chown -R www-data:www-data /var/www/storage /var/www/bootstrap/cache /var/www/database \
    && chmod -R 775 /var/www/storage /var/www/bootstrap/cache

WORKDIR /var/www
EXPOSE 80
ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
