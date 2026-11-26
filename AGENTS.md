# AGENTS.md — Rumah Kos Management App

## Current state

- This directory contains **only** the design document: `Perancangan Aplikasi Manajemen Rumah Kos.md` (Indonesian). The CodeIgniter 4 app **does not exist yet** — future sessions scaffold it here.
- That document is the single source of truth for requirements: DB schema (§4), routes (§7), business flows (§5), cron jobs (§10), reports (§11). Read the relevant section **before** implementing a module; don't invent schema or routes.
- Git gotcha: the enclosing git repo is rooted at `C:\`, not at this folder. `git add` / `commit` from here sweeps the entire drive — verify paths before committing.

## Stack & environment (verified)

- CodeIgniter 4, PHP 8.1+ (local XAMPP PHP is 8.2), MySQL/MariaDB, Tailwind CSS 3, jQuery + AJAX, Dompdf, Chart.js, SweetAlert2, DataTables (server-side).
- Composer, PHP, and Node are on PATH. MySQL CLI is **not**: use `C:\xampp\mysql\bin\mysql.exe` (XAMPP, user `root`).
- Document root must be CodeIgniter's `public/`, not the app root. Locally under `htdocs`, access via `http://localhost/kos/public/` or create a vhost.
- Timezone Asia/Jakarta, currency IDR only.

## Non-negotiable conventions (from the design doc)

- **Two-layer authorization** — route filters (`auth`, `role:…`, `property.scope`) AND model/query-level scoping by `property_id`. Every operational table has `property_id`; `pengelola` users must never read another property's data even by editing IDs in URLs (IDOR). Tenants are limited by matching `tenant_id`.
- Roles are `admin`, `pengelola`, `penghuni`; route groups `/admin`, `/manager`, `/tenant`; post-login redirect follows role.
- Schema changes **only via migrations**. Tables: lowercase plural, columns `snake_case`; every table gets `id`, `created_at`, `updated_at` (+ `deleted_at` where soft delete applies — tenants, contracts). Money is `DECIMAL(14,2)`.
- Enum values and all UI text are **Indonesian** (e.g. room status `tersedia/terisi/perawatan/nonaktif`, invoice status `draft/terbit/sebagian/lunas/jatuh_tempo/batal`). Keep enum spellings exactly as documented in §4.
- AJAX responses use one JSON envelope: `{ status, message, data, errors }`.
- Billing must be **idempotent**: unique key on contract + period prevents duplicate invoices; `spark billing:generate` skips existing periods and is safe to re-run.
- Scheduled spark commands (daily cron): `billing:generate`, `invoice:remind`, `contract:expire`, `maintenance:remind`, `backup:db`.
- Document number formats: `INV/{YYYY}/{MM}/{SEQ}`, `KTR/{YYYY}/{MM}/{SEQ}`, `TKT-{SEQ}`.
- CSV exports: semicolon separator + UTF-8 BOM (for Indonesian Excel).
- Financial integrity: FK `ON DELETE RESTRICT`, wrap multi-table ops (payments, check-out, deposit refund) in DB transactions, log significant actions to `activity_logs`.
- Uploads go to `writable/uploads`, served through a permission-checking controller — never direct public URLs.
