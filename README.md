# Rental Manager

Public Symfony rental-management application. It keeps people, units, leases, payment months, documents, templates, and notes in one admin UI. Document generation fills local DOCX templates from the database.

The repository is ready for a quick local start with Docker Compose. You can load a synthetic demo dataset or start empty and create only the first administrator.

## Requirements

- Docker Engine and Docker Compose
- Ports `8087` free on the host, or another port set with `APP_PORT`

No local PHP, Composer, or MariaDB install is required for the Docker path. The first container start installs PHP packages automatically.

## Quick start with demo data

```bash
git clone https://github.com/DariuszMitas/proLokator.pl-rental-manager.git
cd proLokator.pl-rental-manager
./scripts/install.sh --demo
```

Open [http://127.0.0.1:8087](http://127.0.0.1:8087).

Demo administrator:

- Email: `admin@example.test`
- Password: `DemoAdmin!2026`

The JSON API uses `Authorization: Bearer demo-api-token`.

## Quick start without demo records

```bash
git clone https://github.com/DariuszMitas/proLokator.pl-rental-manager.git
cd proLokator.pl-rental-manager
ADMIN_EMAIL=you@example.test ADMIN_PASSWORD='choose-a-password' ./scripts/install.sh --no-demo
```

This creates the schema, default DOCX templates, and one administrator. It does not create people, units, or leases.

## What the demo contains

- Administrator-only UI. People have no login.
- Synthetic owner Anna Nowak and tenant Piotr Zielinski
- Occupied unit **Maple 12/4**, Warsaw
- Vacant unit **Oak 7**, Poznan
- Local lease and amendment generation
- Current-month payment tracking

Reset the demo at any time:

```bash
docker compose exec php php bin/console app:demo:reset
```

## Documentation

- [Installation and deployment](docs/INSTALL.md)
- [JSON API](docs/API.md)
- [Security notes](SECURITY.md)

## Tests

```bash
docker compose exec php php bin/phpunit
```

## License

MIT. See [LICENSE](LICENSE).
