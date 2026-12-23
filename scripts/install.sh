#!/bin/sh
set -eu

ROOT=$(CDPATH= cd -- "$(dirname "$0")/.." && pwd)
cd "$ROOT"

MODE=demo
for arg in "$@"; do
  case "$arg" in
    --demo) MODE=demo ;;
    --no-demo|--empty) MODE=empty ;;
    -h|--help)
      echo "Usage: ./scripts/install.sh [--demo|--no-demo]"
      echo "  --demo      Start the stack and load synthetic demo data (default)."
      echo "  --no-demo   Start the stack with an empty dataset and create one administrator."
      exit 0
      ;;
    *)
      echo "Unknown option: $arg" >&2
      exit 1
      ;;
  esac
done

if [ ! -f .env ]; then
  cp .env.example .env
fi

if [ "$MODE" = empty ] && [ -z "${ADMIN_EMAIL:-}" ]; then
  echo "Empty install requires ADMIN_EMAIL and ADMIN_PASSWORD." >&2
  echo "Example:" >&2
  echo "  ADMIN_EMAIL=admin@example.test ADMIN_PASSWORD='choose-a-password' ./scripts/install.sh --no-demo" >&2
  exit 1
fi
if [ "$MODE" = empty ] && [ -z "${ADMIN_PASSWORD:-}" ]; then
  echo "Empty install requires ADMIN_EMAIL and ADMIN_PASSWORD." >&2
  exit 1
fi

docker compose up -d --build

echo "Waiting for the application container..."
i=0
until docker compose exec -T php php bin/console about >/dev/null 2>&1; do
  i=$((i + 1))
  if [ "$i" -ge 90 ]; then
    echo "The PHP container did not become ready in time." >&2
    docker compose logs php | tail -n 80 >&2
    exit 1
  fi
  sleep 2
done

if [ "$MODE" = demo ]; then
  docker compose exec -T php php bin/console app:install --demo --no-interaction
  echo
  echo "Open http://127.0.0.1:${APP_PORT:-8087}"
  echo "Demo login: admin@example.test / DemoAdmin!2026"
  exit 0
fi

docker compose exec -T \
  -e ADMIN_EMAIL="$ADMIN_EMAIL" \
  -e ADMIN_PASSWORD="$ADMIN_PASSWORD" \
  php php bin/console app:install --no-interaction

echo
echo "Open http://127.0.0.1:${APP_PORT:-8087}"
echo "Sign in as ${ADMIN_EMAIL}"
