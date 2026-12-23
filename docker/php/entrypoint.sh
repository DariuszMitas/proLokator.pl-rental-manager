#!/bin/sh
set -eu

mkdir -p /var/www/html/var/uploads /var/www/html/var/templates /var/www/html/var/cache /var/www/html/var/log
chown -R www-data:www-data /var/www/html/var || true
chmod -R a+rwX /var/www/html/var/uploads /var/www/html/var/templates || true

if [ ! -f /var/www/html/vendor/autoload.php ]; then
  echo "Installing PHP dependencies..."
  composer install --no-interaction --prefer-dist --working-dir=/var/www/html
  chmod -R a+rX /var/www/html/vendor || true
fi

if [ -n "${DATABASE_URL:-}" ]; then
  echo "Waiting for MariaDB..."
  i=0
  until php -r '
    $url = getenv("DATABASE_URL");
    if (!$url) { exit(1); }
    $parts = parse_url($url);
    $host = $parts["host"] ?? "database";
    $port = $parts["port"] ?? 3306;
    $user = $parts["user"] ?? "app";
    $pass = $parts["pass"] ?? "app";
    $db = ltrim($parts["path"] ?? "/rental", "/");
    new PDO("mysql:host={$host};port={$port};dbname={$db}", $user, $pass);
  ' >/dev/null 2>&1; do
    i=$((i + 1))
    if [ "$i" -ge 60 ]; then
      echo "MariaDB did not become ready in time." >&2
      exit 1
    fi
    sleep 2
  done
fi

exec "$@"
