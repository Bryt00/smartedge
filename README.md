# SmartEdge Tech Academy — Institutional Platform

Unified institutional website, admissions & cohort intake engine, official admission letter merge studio, automated domain email provisioner, Google Gemini AI auto-assessment & Excel gradebook studio, bursary/MoMo ledger, 22-department workflow hub, and embedded LMS classroom built on **Laravel 13**, **Inertia.js**, **Vue 3 + TypeScript**, and **PostgreSQL 16**.

> **Document root:** `laravel/public`. The repository root is not web-servable and its `.htaccess` fails closed.

## Quickstart: Docker Compose (Recommended — Auto-Migrates & Seeds)

```bash
# Optional: customize ports, DB_URL, SMTP, GEMINI_API_KEY, or SEED_MODE=production
cp .env.docker.example .env

# Build containers, start PostgreSQL + PHP-FPM + Nginx + Queue Worker + Scheduler,
# run all migrations, and automatically seed the database on first boot:
docker compose up -d --build

# View live boot & seeder logs:
docker compose logs -f app
```

- **App URL**: `http://localhost:8080` locally (or `https://portal.smartedgetech-academy.net` in production, `GET /api/health`)
- **Shared VPS**: set a unique `COMPOSE_PROJECT_NAME`, `APP_PORT`, and `DB_PORT_HOST` per stack in `.env`. The app and PostgreSQL ports are published on `127.0.0.1` only; put host Nginx/Apache in front of `127.0.0.1:${APP_PORT}` for public HTTPS.
- **PostgreSQL Database & Port**: `smartedge_db` on host port `5434` (supports optional `DB_URL` / `DATABASE_URL`)
- **Seeding Modes**:
  - `APP_ENV=staging` (default) $\rightarrow$ `StagingDemoSeeder` (roles, permissions, 22 departments, 9 programs, 20+ courses, cohorts, LMS quizzes, and QA accounts).
  - `APP_ENV=production` or `SEED_MODE=production` $\rightarrow$ `ProductionBootstrapSeeder` (clean institutional structure + single Super Admin account; zero fake students or demo passwords).
  - Manual re-seed anytime: `docker compose exec app php artisan db:seed --force`

## Quickstart: Bare-Metal VPS / cPanel Deployment

- **Full System & Deployment Documentation**: [docs/SYSTEM_DOCUMENTATION.md](docs/SYSTEM_DOCUMENTATION.md)
- **Automated Deployment Script**: [deploy/deploy.sh](deploy/deploy.sh)
- **Ubuntu/Debian VPS Provisioner**: [deploy/provision-server.sh](deploy/provision-server.sh)
- **Database & Storage Backup Script**: [deploy/backup-db.sh](deploy/backup-db.sh)
- **Env Templates**: [laravel/.env.staging.example](laravel/.env.staging.example) · [laravel/.env.example](laravel/.env.example)

```bash
chmod +x deploy/*.sh
./deploy/deploy.sh --env=staging --seed
# or for live production:
./deploy/deploy.sh --env=production --seed
```
