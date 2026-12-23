# Installation and deployment

## Docker Compose

The default stack builds a PHP 8.2 Apache image and starts MariaDB 10.11. On first start the PHP container installs Composer packages if `vendor/` is missing. The web port is published on all interfaces so the app is reachable from localhost and from other machines on the same network. MariaDB stays on the Compose network.

```bash
./scripts/install.sh --demo
```

or

```bash
ADMIN_EMAIL=you@example.test ADMIN_PASSWORD='choose-a-password' ./scripts/install.sh --no-demo
```

Equivalent manual steps:

```bash
cp .env.example .env
docker compose up -d --build
docker compose exec php php bin/console app:install --demo
```

Empty install:

```bash
docker compose exec php php bin/console app:install --email=you@example.test --password='choose-a-password'
```

## Configuration

Copy `.env.example` to `.env.local` for local overrides.

| Variable | Purpose |
| --- | --- |
| `APP_PORT` | Host port published by Compose. Default `8087`. |
| `APP_SECRET` | Symfony secret. Change it before any public deployment. |
| `DEMO_API_TOKEN` | Bearer token for `/api/v1`. |
| `ADMIN_EMAIL` / `ADMIN_PASSWORD` | First administrator for an empty install. |
| `DATABASE_URL` | Used outside Compose. Inside Compose the PHP service talks to `database`. |

## Demo walkthrough

1. Sign in as `admin@example.test`.
2. Open **Maple 12/4**. The card shows owner Anna Nowak and tenant Piotr Zielinski.
3. Generate a lease and download the DOCX.
4. Mark the current month paid.
5. Open vacant **Oak 7** and try to generate an amendment. The request is rejected.

## Reset and stop

```bash
docker compose exec php php bin/console app:demo:reset
docker compose down
```

`app:demo:reset` rebuilds only this application's database and local `var/uploads` / `var/templates` directories.

To remove the database volume as well:

```bash
docker compose down -v
```

## Production notes

This repository is a public demo. Before exposing it beyond a trusted network:

- Set a unique `APP_SECRET`
- Replace `DEMO_API_TOKEN`
- Use a strong administrator password
- Do not load the public demo account
- Put the app behind HTTPS
- Keep MariaDB unpublished

`APP_ENV=prod` can be set in Compose after you provide production secrets. The default Compose file runs in `dev` so a first local start stays simple.

## Host install without Docker

If PHP 8.2 with `pdo_mysql`, `gd`, `intl`, and `zip` is already available:

```bash
composer install
cp .env.example .env.local
# point DATABASE_URL at your MariaDB schema
php bin/console app:install --demo
php -S 127.0.0.1:8087 -t public
```
