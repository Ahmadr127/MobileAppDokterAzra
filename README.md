# DokterAzra — Monorepo Ekosistem Digital Terpadu RS Azra

DokterAzra mengintegrasikan aplikasi web terpadu dan aplikasi mobile di atas 1 basis data bersama (`dokterazra_db`):
1. `backend/web-dokter`: Aplikasi Web Terpadu RS Azra (Laravel + Blade + Sanctum REST API) dengan 1 halaman masuk (`/login`) dan RBAC 3 peran:
   - **Dokter (`doctor`)**: Portal Mobile-Web Dokter (`/beranda`, `/pasien`, `/jasmed`, `/cuti`, `/notifikasi`, `/akun`)
   - **Menejer (`menejer`)**: Web Dashboard (`/dasbor/*`) — Approval Cuti Tingkat 1, Manajemen Jasmed, Informasi RS, & Jadwal Pasien
   - **Direktur (`direktur`)**: Web Dashboard (`/dasbor/*`) — Approval Cuti Tingkat 2 Final, Manajemen Jasmed, Informasi RS, & Jadwal Pasien
2. `frontend/aplikasi-mobile`: Klien Mobile Dokter (Flutter 3.x / Dart)
3. `backend/database`: Skema master 11 tabel PostgreSQL (`schema.sql`), migrasi ekosistem, dan seeder idempoten

## Struktur Direktori
- `backend/`
  - `web-dokter/` : Aplikasi Web Terpadu (Portal Dokter + Web Dashboard + REST API Gateway)
    - `app/Http/Controllers/Web/` : Kontroler Portal Dokter & Login Terpadu
    - `app/Http/Controllers/Dashboard/` : Kontroler Web Dashboard (Cuti, Jasmed, Pengumuman, Jadwal Pasien)
    - `app/Http/Controllers/Api/` : REST API untuk Aplikasi Mobile
    - `resources/views/` : Tampilan Portal Dokter (`auth/`, `doctor/`, `patients/`, `jasmed/`, `leaves/`, `notifications/`, `account/`, `layouts/`) dan Web Dashboard (`dasbor/`, `tata-letak/`)
  - `database/` : Skema master 11 tabel PostgreSQL (`schema.sql`), migrasi ekosistem, dan seeder
- `frontend/`
  - `aplikasi-mobile/` : Aplikasi mobile dokter (Flutter / Dart) dengan struktur `lib/inti/` dan `lib/fitur/`
- `storage/` : Penyimpanan berkas lampiran cuti bersama (`storage/bukti-cuti/`)
- `docs/` : Spesifikasi API dan panduan arsitektur
