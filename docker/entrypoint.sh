#!/bin/sh
set -e

# 1) APP_KEY 缺失时兜底生成（生产务必通过环境变量提供）
if [ -z "$APP_KEY" ]; then
  echo "[entrypoint] APP_KEY 未设置，临时生成（重启失效，请尽快在 .env.production 填入）"
  php artisan key:generate --force
fi

# 2) 确保 SQLite 文件存在（挂载自宿主机 ./data/database.sqlite）
if [ ! -f /var/www/database/database.sqlite ]; then
  touch /var/www/database/database.sqlite
  chown www-data:www-data /var/www/database/database.sqlite
fi

# 3) 确保运行时可写目录结构存在（无论是否挂载 storage 卷）
mkdir -p /var/www/storage/framework/cache/data \
         /var/www/storage/framework/sessions \
         /var/www/storage/framework/views \
         /var/www/storage/framework/testing \
         /var/www/storage/app/public \
         /var/www/storage/logs
chown -R www-data:www-data /var/www/storage

# 4) 依据当前环境变量重建缓存（配置变更后重启即生效）
php artisan config:cache
php artisan route:cache
php artisan view:cache

# 5) 幂等迁移：首次建表，之后无影响
php artisan migrate --force

# 6) 启动 PHP-FPM + Nginx
exec /usr/bin/supervisord -c /etc/supervisor/conf.d/supervisord.conf
