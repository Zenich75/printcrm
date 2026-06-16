# CRM Printing Production

Internal CRM system for managing print production orders, from creation
through design, production, shipping, and payment reconciliation.

## Requirements

- Docker 24+
- Docker Compose v2

## Quick Start

```bash
git clone <repo-url> crm-printing && cd crm-printing
cp .env.example .env
# Edit .env: set APP_KEY (generate below), DB passwords, PrivatBank credentials
docker compose up -d
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate --seed
# Outputs admin email and temporary password
```

Open: http://localhost:8080

Login with the seeded admin credentials and change the password on first login.

## Running Tests

```bash
docker compose exec db mysql -uroot -psecret \
  -e "CREATE DATABASE IF NOT EXISTS crm_printing_test;"
docker compose exec app php artisan test
```

## Useful Commands

```bash
# Create a user manually
php artisan user:create "Name" email@example.com admin|manager|designer

# Trigger bank transaction import manually
php artisan queue:work --queue=bank --once

# View failed jobs
php artisan queue:failed

# Retry failed jobs
php artisan queue:retry all

# Clear all caches
php artisan optimize:clear
```

## Architecture

See `docs/ARCHITECTURE.md` for system design decisions.
See `docs/TSD.md` for technical implementation details.
See `docs/PRD.md` for business requirements.
