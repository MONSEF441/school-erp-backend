## Quickstart (Docker, PostgreSQL 16 & Laravel 11)

```markdown
## Quickstart

### 1. Clone & Configure Environment
```bash
git clone [https://github.com/MONSEF441/school-erp-backend.git](https://github.com/MONSEF441/school-erp-backend.git)
cd school-erp-backend
cp .env.example .env

```

Update `.env` for your local environment:

* Set `DB_CONNECTION=pgsql`, `DB_HOST=school-erp-pg`, `DB_PORT=5432`, and your database/role credentials (use a migration/admin role for schema changes, and a least-privilege `NOSUPERUSER` + `NOBYPASSRLS` app role with `CREATE` revoked on `public` for runtime queries).
* Set `SESSION_DOMAIN`, `SANCTUM_STATEFUL_DOMAINS`, and `CORS_ALLOWED_ORIGINS` to match your subdomain SPA origins.

### 2. Start PostgreSQL 16 on the Shared Network

```bash
docker network create school-erp-net
docker run -d --name school-erp-pg --network school-erp-net \
  -e POSTGRES_DB=school_erp_test \
  -e POSTGRES_USER=postgres \
  -e POSTGRES_PASSWORD=<your-db-password> \
  -p 5432:5432 \
  postgres:16-alpine

```

### 3. Build the PHP 8.4 + `pdo_pgsql` Image

```bash
docker build -f Dockerfile.test -t school-erp-php84-pg .

```

### 4. Install Dependencies, Generate Key & Migrate

```bash
docker run --rm --network school-erp-net -v "${PWD}:/app" -w /app \
  school-erp-php84-pg composer install

docker run --rm --network school-erp-net -v "${PWD}:/app" -w /app \
  school-erp-php84-pg php artisan key:generate

docker run --rm --network school-erp-net -v "${PWD}:/app" -w /app \
  -e DB_USERNAME=postgres -e DB_PASSWORD=<your-db-password> \
  school-erp-php84-pg php artisan migrate --force

```

### 5. Run Tests

```bash
docker run --rm --network school-erp-net -v "${PWD}:/app" -w /app \
  school-erp-php84-pg php artisan test

```

```

```
