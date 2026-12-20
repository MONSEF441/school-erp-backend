# School ERP Backend

Laravel multi-tenant backend API for [MONSEF441/school-erp-backend](https://github.com/MONSEF441/school-erp-backend), including a temporary test frontend at `docs/demo-frontend.html` on `main`.

## 1. Clone & Configure Environment

```bash
git clone https://github.com/MONSEF441/school-erp-backend.git
cd school-erp-backend
cp .env.example .env

```

Update `.env` for your local environment:

* Set `DB_CONNECTION=pgsql`, `DB_HOST=school-erp-pg`, `DB_PORT=5432`, and your database/role credentials (use a migration/admin role for schema changes, and a least-privilege `NOSUPERUSER` + `NOBYPASSRLS` app role with `CREATE` revoked on `public` for runtime queries).
* Set `SESSION_DOMAIN`, `SANCTUM_STATEFUL_DOMAINS`, and `CORS_ALLOWED_ORIGINS` to match your subdomain SPA origins.

## 2. Start PostgreSQL 16 on the Shared Network

```bash
docker network inspect school-erp-net >/dev/null 2>&1 || docker network create school-erp-net
docker run -d --name school-erp-pg --network school-erp-net \
  -e POSTGRES_DB=school_erp_test \
  -e POSTGRES_USER=postgres \
  -e POSTGRES_PASSWORD=<your-db-password> \
  -p 5432:5432 \
  postgres:16-alpine

```

## 3. Build the PHP 8.4 + `pdo_pgsql` Image

```bash
docker build -f Dockerfile.test -t school-erp-php84-pg .

```

## 4. Install Dependencies, Generate Key & Migrate

Use `$(pwd)` in Bash/Zsh or `${PWD}` in PowerShell for the volume mount.

```bash
docker run --rm --network school-erp-net -v "$(pwd):/app" -w /app \
  school-erp-php84-pg composer install

docker run --rm --network school-erp-net -v "$(pwd):/app" -w /app \
  school-erp-php84-pg php artisan key:generate

docker run --rm --network school-erp-net -v "$(pwd):/app" -w /app \
  -e DB_USERNAME=postgres -e DB_PASSWORD=<your-db-password> \
  school-erp-php84-pg php artisan migrate --force

```

## 5. Run Tests

```bash
docker run --rm --network school-erp-net -v "$(pwd):/app" -w /app \
  school-erp-php84-pg php artisan test

```

* **RLS verification note:** Migrations above use the admin/migration user (`postgres`). To verify Row-Level Security enforcement, run runtime/test checks against the `NOSUPERUSER` + `NOBYPASSRLS` application role rather than `postgres`.

## 6. Testing the Demo Frontend

A standalone test UI is included at `docs/demo-frontend.html` (commit `ee623ab` on `main`).

```bash
# Serve over HTTP (avoid file:// so CORS and cookies behave normally)
python3 -m http.server 5173 -d docs

```

1. Open `http://localhost:5173/demo-frontend.html`.
2. **Offline / mock check:** Click **Try demo mode** (uses in-memory sample data).
3. **Live API check:** Point the API base URL at `[http://127.0.0.1:8080/api](http://127.0.0.1:8080/api)` (or your tenant host), sign in with `admin@demo.school-erp.local` (or your seeded account), and confirm `http://localhost:5173` is listed in `CORS_ALLOWED_ORIGINS`.

> **Cleanup note:** Once testing wraps up, remove `docs/demo-frontend.html` in a follow-up commit if you want `MONSEF441/school-erp-backend` to stay strictly API-only.
