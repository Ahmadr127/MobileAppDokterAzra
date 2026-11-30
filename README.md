# DokterAzra — Monorepo Ekosistem Digital Terpadu RS Azra

DokterAzra mengintegrasikan 3 aplikasi dalam 1 monorepo di atas 1 basis data PostgreSQL bersama (`dokterazra_db`):
1. `frontend/aplikasi-mobile`: Klien Mobile Dokter (Flutter 3.x / Dart)
2. `backend/web-dokter`: Portal Web Dokter & Mobile REST API Gateway (Laravel 11 Monolith + Blade + Sanctum)
3. `backend/web-dashboard`: Portal Operasional SDM, Keuangan & Manajemen RS (Laravel 11 Monolith + Blade + RBAC)
4. `backend/database`: Skema master 11 tabel PostgreSQL, migrasi ekosistem, & seeder idempoten

## Struktur Direktori
- `frontend/`
  - `aplikasi-mobile/` : Aplikasi mobile dokter (Flutter / Dart)
- `backend/`
  - `web-dokter/` : Portal web dokter & REST API gateway (Laravel 11)
  - `web-dashboard/` : Portal web dashboard operasional RS Azra (Laravel 11)
  - `database/` : Skema master 11 tabel PostgreSQL (`schema.sql`), migrasi ekosistem, dan seeder idempoten
- `storage/` : Penyimpanan berkas lampiran cuti bersama (`storage/bukti-cuti/`)
- `docs/` : Spesifikasi API dan panduan arsitektur
