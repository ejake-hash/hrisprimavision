# Prima Vision — HRIS & HCM

Platform HRIS & HCM berbasis cloud untuk UKM/SME Indonesia (5–250 karyawan), dengan
**payroll & compliance otomatis** (BPJS, PPh 21 TER, THR, lembur), absensi GPS, cuti,
ESS/PWA, dan reimbursement.

> Dokumen acuan tunggal (single source of truth): **[docs/PRD.md](docs/PRD.md)**.

## Arsitektur

Monorepo **decoupled** — backend dan frontend adalah dua aplikasi terpisah yang
berkomunikasi lewat REST API (`/api/v1`):

```
┌─────────────────────┐      HTTPS / REST (/api/v1)      ┌──────────────────────────┐
│  frontend/          │  ───────────────────────────▶   │  backend/                │
│  React 19 + Vite    │      Sanctum Bearer token        │  Laravel 13 REST API     │
│  SPA (Admin/HR)     │  ◀───────────────────────────   │  PostgreSQL 16 · Redis   │
│  + PWA (Karyawan)   │             JSON                 │  Horizon (queue)         │
└─────────────────────┘                                  └──────────────────────────┘
```

## Struktur Repo

```
HRIS-PrimaVision/
├── backend/            # Laravel 13 — REST API only (/api/v1), multi-tenant (tenant_id + RLS)
├── frontend/           # React 19 + Vite + TypeScript — SPA + PWA
├── docs/               # Dokumentasi
│   ├── PRD.md          # Product Requirements Document (acuan tunggal)
│   ├── Matriks-Routing-Persetujuan.md
│   └── mockups/        # Mockup UI (HTML)
├── docker-compose.yml  # PostgreSQL 16 + Redis 7 untuk dev lokal
├── .editorconfig · .gitattributes · .gitignore · .nvmrc
└── README.md
```

## Tech Stack

| Lapisan | Teknologi |
|---|---|
| Backend | Laravel 13 (PHP 8.3+), REST API |
| Frontend | React 19 + Vite + TypeScript |
| UI | Tailwind CSS + shadcn/ui (Radix UI) |
| Data & State | TanStack Query + Zustand · TanStack Table |
| Form | React Hook Form + Zod |
| Database | PostgreSQL 16 (multi-tenant: `tenant_id` + Row-Level Security) |
| Cache/Queue | Redis + Laravel Horizon |
| Auth | Laravel Sanctum (Bearer token) + spatie/laravel-permission (RBAC) |
| Mobile | PWA (Vite PWA + Workbox) |

## Prasyarat

- PHP **8.3+** & Composer 2
- Node.js **20+** & npm
- PostgreSQL **16** & Redis (via `docker compose up -d`, atau instalasi lokal)

## Quickstart

```bash
git clone https://github.com/ejake-hash/hrisprimavision.git
cd hrisprimavision
```

### 1. Infrastruktur (PostgreSQL + Redis)

```bash
docker compose up -d
```

> Belum pakai Docker? Jalankan PostgreSQL 16 & Redis lokal, lalu samakan kredensial di `backend/.env`.

### 2. Backend (Laravel API) — http://localhost:8001

```bash
cd backend
cp .env.example .env
composer install
php artisan key:generate
php artisan migrate
php artisan serve
```

### 3. Frontend (React SPA) — http://localhost:5173

```bash
cd frontend
cp .env.example .env
npm install
npm run dev
```

## Konvensi

- **Bahasa:** kode & komentar teknis boleh EN; UI & dokumen produk Bahasa Indonesia.
- **Commit:** ikuti Conventional Commits (`feat:`, `fix:`, `chore:`…).
- **Multi-tenant:** setiap query bisnis wajib ter-scope `tenant_id` (Global Scope + RLS).

## Roadmap

MVP: Core HR · Payroll+Compliance · Attendance · Leave · ESS/PWA · Reimbursement · Reporting dasar.
Detail milestone di [docs/PRD.md §13](docs/PRD.md).
