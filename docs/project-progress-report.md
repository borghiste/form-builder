# PickForm


A multi-tenant form builder. Organizations create forms with a drag-and-drop builder, invite their team, and collect submissions, with security treated as a design requirement rather than an afterthought.

**Stack:** Laravel 12 (REST API, Sanctum) · React 19 · TypeScript · Material UI 7 · Zustand · Vite

> **Status:** work in progress. Authentication, invitations, form CRUD, submissions and tenant isolation are implemented. Advanced field options and validation rules in the builder are still being completed. See [docs/project-progress-report.md](docs/project-progress-report.md) for the up-to-date state and known issues.

---

## Features

- **Form builder**: field sidebar, drop zone, live preview, validation panel
- **Form management**: create, edit, list and delete forms
- **Submissions**: authenticated submission, per-form and organization-wide listing, deletion by authorized users
- **Organizations and roles**: each user belongs to an organization, with `admin` and `user` roles
- **Invitations**: admins invite members by email; invited users register through a one-time link

## Security

Security decisions are documented, not just implemented:

- **Tenant isolation**: every model is scoped to its organization (`BelongsToOrganization`), access is enforced by policies, and cross-tenant access is covered by dedicated tests (`TenantIsolationTest`)
- **Invitation tokens**: random tokens, only the SHA-256 hash is stored, 7-day expiry, one-time acceptance inside a database transaction, token carried in the URL fragment, never exposed when listing invitations
- **Rate limiting** on registration, invited registration, login and magic-link requests
- **Security headers**: strict Content-Security-Policy, `X-Content-Type-Options`, `Referrer-Policy`, HSTS, and HTTP→HTTPS redirect in production
- **Log redaction**: a Monolog processor masks sensitive keys and values before they reach the logs
- **Inactive users** are blocked at the middleware level

Details: [Invitation and registration security](docs/invitation-registration-security.md) · [Sensitive data in logs](docs/logging-security.md)

## Requirements

- PHP ≥ 8.2 and Composer
- Node.js ≥ 18
- MySQL or PostgreSQL

## Getting started

```bash
git clone https://github.com/borghiste/form-builder.git
cd form-builder

./setup.sh   # installs backend and frontend dependencies, copies .env, generates the key, runs migrations
```

Before running `setup.sh`, make sure a database exists. Then edit `backend/.env` with your credentials (`DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`). If the migration step fails, fix the values and run `php artisan migrate` from `backend/`.

Start both servers:

```bash
./start.sh
```

- API: http://127.0.0.1:8000
- Frontend: http://127.0.0.1:5173

Optional development data: `php artisan db:seed --class=DevUserSeeder` (from `backend/`).

## Tests

```bash
# backend
cd backend && php artisan test

# frontend
cd frontend && npx vitest run
```

## Project structure

```
backend/    Laravel API: controllers, services, policies, middleware, migrations, tests
frontend/   React + TypeScript app: builder, stores, routes, tests
docs/       Requirements, security notes, progress report
```

## Documentation

- [Requirements](docs/Requirements-Document.md)
- [Progress report](docs/project-progress-report.md)
- [Invitation and registration security](docs/invitation-registration-security.md)
- [Sensitive data in logs](docs/logging-security.md)