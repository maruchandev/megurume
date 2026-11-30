#!/usr/bin/env bash
set -euo pipefail

cd /workspace/backend

if [ ! -f artisan ]; then
  echo "初回セットアップ: Laravel 12を準備しています..."
  composer create-project laravel/laravel:^12.0 /tmp/laravel --no-interaction
  cp -a /tmp/laravel/. /workspace/backend/
fi

cd /workspace/backend

echo "Composer依存関係を確認しています..."
composer install --no-interaction --prefer-dist

if [ ! -f .env ]; then
  cp .env.example .env
fi

set_env() {
  key="$1"
  value="$2"
  if grep -q "^${key}=" .env; then
    sed -i "s|^${key}=.*|${key}=${value}|" .env
  else
    printf '%s=%s\n' "$key" "$value" >> .env
  fi
}

set_env DB_CONNECTION mysql
set_env DB_HOST db
set_env DB_PORT 3306
set_env DB_DATABASE megourmet
set_env DB_USERNAME app
set_env DB_PASSWORD app

php artisan config:clear

# 再構築しても既存の暗号化データを読めるよう、設定済みのキーは維持する。
if php -r '
require "vendor/autoload.php";
$app = require "bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
exit(config("app.key") ? 1 : 0);
'; then
  php artisan key:generate --force
fi

echo "DBテーブルとテスト用管理者を準備しています..."
php artisan migrate --force
php artisan db:seed --class=AdminSeeder --force

echo "セットアップ完了。Laravelは http://localhost:8000 で開きます。"

