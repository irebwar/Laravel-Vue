# LaraVue — Editorial Publishing & RBAC API Platform

[![CI](https://github.com/irebwar/Laravel-Vue/actions/workflows/ci.yml/badge.svg)](https://github.com/irebwar/Laravel-Vue/actions/workflows/ci.yml)
![PHP 8.4+](https://img.shields.io/badge/PHP-8.4%2B-777BB4?logo=php&logoColor=white)
![Laravel 13](https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white)
![Vue 3](https://img.shields.io/badge/Vue-3.5-4FC08D?logo=vuedotjs&logoColor=white)
![Tailwind CSS v4](https://img.shields.io/badge/Tailwind_CSS-v4-06B6D4?logo=tailwindcss&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-8%20%2F%20MariaDB-4479A1?logo=mysql&logoColor=white)

A full-stack editorial publishing platform built with **Laravel 13**, **Vue 3 (Composition API)**, **Tailwind CSS v4**, and **MySQL**. It pairs a fast public article reader with a role-based management dashboard, policy-enforced APIs, and an immutable append-only audit trail.

---

## Architecture Overview

```mermaid
flowchart LR
    Client["Vue 3 SPA / API Client"] --> SecHeaders["SecurityHeaders Middleware"]
    SecHeaders --> Throttle["Rate Limiters (login / public-api / admin-api)"]
    Throttle --> PublicAPI["Public API (Validated Search + View Cooldown)"]
    Throttle --> AuthAPI["Stateful Session Auth (CSRF + Regenerate)"]
    Throttle --> PanelGuard["EnsureUserCanAccessPanel"]
    PanelGuard --> Policies["Laravel Policies (Post / Category / User / AuditLog)"]
    Policies --> Controllers["Admin API Controllers"]
    Controllers --> Audit["AuditLogger Service (Append-Only)"]
    PublicAPI --> DB[("MySQL")]
    Controllers --> DB
    Audit --> DB
```

### Key Engineering & Security Controls

- **RBAC & Laravel Policies:** Users carry an explicit `UserRole` enum (`admin`, `editor`, `viewer`). Every management action is authorized via `PostPolicy`, `CategoryPolicy`, `UserPolicy`, and `AuditLogPolicy` (`Gate::authorize()` + `FormRequest::authorize()`).
- **Last-Admin Protection:** Role demotions and user deletions execute inside a pessimistic `DB::transaction` (`lockForUpdate()`) that blocks removing or demoting the last remaining administrator (`422`).
- **Append-Only Audit Log:** Every post creation, status transition (`draft <-> published`), update, deletion, category mutation, and user role change is recorded with `old_values`, `new_values`, `ip_address`, and `user_agent`. The `AuditLog` model throws `LogicException` on `updating` or `deleting` hooks.
- **Rate Limiting & Brute-Force Protection:**
  - `POST /api/auth/login` — 5 attempts/minute per `email + IP`.
  - `/api/public/*` — 60 requests/minute per IP.
  - `/api/admin/*` — 120 requests/minute per authenticated user.
- **Input Validation & View Inflation Guard:** Bounded `content` (`max:50000`), validated `search` (`max:100`) with `LIKE` wildcard escaping (`%`, `_`, `\`), unique incremented slugs (`slug-2`), and a 30-minute per-client cache cooldown on article view increments.
- **Security Headers Middleware:** Global response headers (`X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`, `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy`, `X-XSS-Protection: 0`).

---

## RBAC Permission Matrix

| Capability | `admin` | `editor` | `viewer` |
| --- | :---: | :---: | :---: |
| Read public articles & categories | ✅ | ✅ | ✅ |
| Access management dashboard | ✅ | ✅ | ❌ (`403`) |
| Create & list posts | ✅ | ✅ | ❌ (`403`) |
| Edit / delete **own** posts | ✅ | ✅ | ❌ (`403`) |
| Edit / delete **any** post | ✅ | ❌ (`403`) | ❌ (`403`) |
| Manage categories (`POST/PUT/DELETE`) | ✅ | ❌ (`403`) | ❌ (`403`) |
| View audit logs & manage user roles | ✅ | ❌ (`403`) | ❌ (`403`) |

---

## API Reference

| Method | Endpoint | Access | Description |
| --- | --- | --- | --- |
| `GET` | `/api/public/posts` | Public (`60/min`) | List published posts (`search`, `category`, `page`) |
| `GET` | `/api/public/posts/{slug}` | Public (`60/min`) | Read published post with 30m view cooldown |
| `GET` | `/api/public/categories` | Public (`60/min`) | List categories with published post counts |
| `GET` | `/api/auth/me` | Session | Get authenticated user & role metadata |
| `POST` | `/api/auth/login` | Guest (`5/min`) | Stateful session login (`admin` & `editor` only) |
| `POST` | `/api/auth/logout` | Authenticated | Invalidate session & regenerate CSRF token |
| `GET` | `/api/admin/stats` | Panel (`120/min`) | Dashboard KPIs & recent posts |
| `GET/POST/PUT/DELETE` | `/api/admin/posts` | `PostPolicy` | List, create, update, or delete posts |
| `GET/POST/PUT/DELETE` | `/api/admin/categories` | `CategoryPolicy` | List (Panel), mutate (Admin only) |
| `GET/PATCH/DELETE` | `/api/admin/users` | `UserPolicy` | Manage user roles & accounts (Admin only) |
| `GET` | `/api/admin/audit-logs` | `AuditLogPolicy` | Filterable append-only audit trail (Admin only) |

---

## Local Setup (MySQL)

1. **Install dependencies & configure environment:**
   ```bash
   composer install
   npm install
   cp .env.example .env
   php artisan key:generate
   ```

2. **Create MySQL database & run migrations with demo seeders:**
   ```sql
   CREATE DATABASE laravel_vue CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```
   ```bash
   php artisan migrate --seed
   ```
   > **Note:** Demo seeders populate sample categories/posts and evaluation accounts (`admin@example.com`, `editor@example.com`, `viewer@example.com` with password `password`) in non-production environments only (`DatabaseSeeder` skips seeding when `APP_ENV=production`).

3. **Run development servers:**
   ```bash
   npm run build
   php artisan serve
   ```
   - Public site: `http://127.0.0.1:8000`
   - Management login: `http://127.0.0.1:8000/admin/login`

---

## Quality Checks & Testing

```bash
# Code formatting (Laravel Pint)
composer lint

# Static analysis (PHPStan / Larastan Level 6)
composer analyse

# Full PHPUnit test suite (36 tests, 232 assertions)
php artisan test

# Production frontend bundle
npm run build
```
