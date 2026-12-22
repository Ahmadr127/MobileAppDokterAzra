# DokterAzra — Sistem Terpadu Pengajuan Cuti & Operasional Dokter RS Azra Bogor

**DokterAzra** adalah platform terintegrasi berbasis Web dan Mobile untuk mengelola pengajuan cuti praktik dokter, penunjukan dokter pengganti satu KSM (Kelompok Staf Medis), alur persetujuan berjenjang (approval workflow), pelaporan periodik, serta pusat notifikasi di **Rumah Sakit Azra Bogor**.

Seluruh klien (Portal Web Dokter, Web Dashboard Operasional, dan Aplikasi Mobile Flutter) terhubung ke satu backend Laravel dan basis data terpusat melalui REST API `/api/v1`.

---

## Fitur Utama

### 1. Portal Dokter (Web & Mobile Flutter)
- **Beranda Terpadu**:
  - Pemberitahuan penunjukan sebagai dokter pengganti cuti (Poli, IGD, Visite).
  - Antrean persetujuan cuti anggota KSM (khusus **Ketua KSM**).
  - Kartu status pengajuan cuti **Menunggu Persetujuan** & aksi cepat pengajuan cuti.
- **Pengajuan & Riwayat Cuti**:
  - Pemilihan tanggal cuti dengan pemblokiran otomatis pada tanggal yang bentrok dengan pengajuan aktif maupun tanggal ketika dokter tersebut sudah disetujui sebagai dokter pengganti dokter lain.
  - Pemilihan dokter pengganti satu KSM (Poli, IGD, Visite) serta unggah lampiran pendukung ke private storage.
  - Pembatalan pengajuan sebelum disetujui tahap pertama dan cetak **Surat Cuti PDF**.
- **Pusat Notifikasi & Pengaturan Akun**:
  - Notifikasi real-time per kategori (*Cuti*, *Umum*, dll.), tandai sudah dibaca, dan preferensi skala font aplikasi.

### 2. Dashboard Operasional & Manajemen (Web & Mobile Flutter)
- **Ringkasan KPI Operasional**: Statistik cuti (giliran persetujuan, diproses, disetujui, ditolak, dibatalkan), jumlah user, dokter aktif, role, dan workflow.
- **Persetujuan Cuti Dokter**: Filter berdasarkan status (*Semua*, *Proses*, *Disetujui*, *Ditolak*, *Dibatalkan*), filter **KSM**, pencarian nama dokter, detail lengkap termasuk **Dokter Ketua KSM**, serta aksi **Setuju / Tolak**.
- **Laporan Cuti Dokter**: Filter periode bulan, status, **KSM**, pencarian nama dokter, rekapitulasi per dokter, serta ekspor **Cetak PDF**.
- **Administrasi RBAC & Workflow**: Manajemen User (termasuk soft-delete & restore), Manajemen Role & Permission granular, dan konfigurasi dinamis **Workflow Approval**.

---

## Peran Pengguna (RBAC) & Alur Persetujuan Cuti

| Peran | Akses Utama |
| --- | --- |
| **Dokter (`doctor`)** | Mengajukan cuti, memantau status, mencetak surat cuti PDF, menerima penunjukan pengganti |
| **Ketua KSM (`ketua_ksm`)** | Seluruh akses Dokter + menyetujui/menolak tahap 1 pengajuan cuti anggota KSM-nya |
| **Manajer (`manajer`)** | Dashboard persetujuan final cuti dokter & laporan cuti |
| **Direktur (`direktur`)** | Dashboard pemantauan cuti dokter & laporan cuti (*monitoring-only*, tanpa aksi approval) |
| **Admin (`admin`)** | Manajemen User, Role/Permission RBAC, Workflow Approval, & laporan |

**Alur Persetujuan Cuti:**
- **Anggota KSM**: `Ketua KSM` → `Manajer` → `Disetujui`
- **Ketua KSM**: langsung ke `Manajer` → `Disetujui`

---

## Struktur Direktori

```text
DokterAzra/
├── webapp/             # Backend & Web App Laravel (Portal Dokter, Dashboard, & REST API /api/v1)
│   ├── app/            # Controllers (Web, Dashboard, Api/V1), Models, Policies, Services
│   ├── config/         # Konfigurasi aplikasi Laravel
│   ├── database/       # Migrations, Seeders, Factories
│   ├── public/         # Entry point web & aset publik
│   ├── resources/      # Blade templates (dokter/, dasbor/, autentikasi/, pdf/) & Tailwind/Vite
│   ├── routes/         # web.php & api.php
│   ├── storage/        # Logs, cache, dan lampiran privat bukti cuti
│   └── tests/          # Feature & Unit tests (PHPUnit)
│
├── mobileapp/          # Aplikasi Mobile Flutter (Android / iOS)
│   ├── android/        # Konfigurasi build Android (Gradle)
│   ├── assets/         # Logo & aset gambar aplikasi
│   ├── lib/            # Source code Dart (core/, models/, features/auth, features/dokter, features/dashboard)
│   └── test/           # Widget & unit tests Flutter
│
├── docs/               # Dokumentasi proyek, AGENTS.md, CLAUDE.md, dan api-contracts/
├── .gitignore          # Aturan ignore root (IDE, OS, secret, artefak build)
└── README.md
```

---

## Tech Stack

- **Backend & Web (`webapp/`)**:
  - PHP `^8.3` & Laravel Framework `^13.17`
  - Laravel Sanctum (autentikasi token API mobile)
  - `barryvdh/laravel-dompdf` `^3.1` (cetak surat cuti & laporan PDF)
  - Tailwind CSS & Vite
  - PostgreSQL / MySQL (kompatibel SQLite untuk pengujian lokal)
  - PHPUnit `^12.5`
- **Mobile (`mobileapp/`)**:
  - Flutter & Dart SDK `^3.13.5`
  - Material 3 UI, HTTP client dengan Sanctum Bearer Token, & penyimpanan lokal

---

## Panduan Instalasi & Menjalankan Proyek

### Prasyarat
- PHP `>= 8.3`, Composer, Node.js & npm
- Database PostgreSQL / MySQL
- Flutter SDK (Dart `>= 3.13.5`)

### 1. Menjalankan Web App & API (`webapp/`)

```powershell
cd webapp
composer install
copy .env.example .env
php artisan key:generate
```

Sesuaikan konfigurasi database di `webapp/.env` (`DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`), lalu jalankan migrasi, seeder, dan build aset:

```powershell
php artisan migrate --seed
npm install
npm run build
php artisan serve
```

Untuk menerima koneksi dari perangkat HP fisik di jaringan Wi-Fi yang sama:

```powershell
php artisan serve --host=0.0.0.0 --port=8000
```

### 2. Menjalankan Mobile App (`mobileapp/`)

```powershell
cd mobileapp
flutter pub get
```

- **Menjalankan di Android Emulator** (otomatis terhubung ke `http://10.0.2.2:8000/api/v1`):
  ```powershell
  flutter run
  ```
- **Menjalankan atau Build APK untuk HP Fisik** (ganti URL dengan IP lokal laptop atau domain HTTPS server):
  ```powershell
  flutter build apk --release --dart-define=API_BASE_URL=http://192.168.1.25:8000/api/v1
  ```
  File APK hasil build tersedia di `mobileapp/build/app/outputs/flutter-apk/app-release.apk`.

---

## Integrasi Main SSO & Sinkronisasi User

DokterAzra terintegrasi dengan **Main SSO RS Azra** (`https://mainsso.devbyrifai.my.id`) untuk sinkronisasi user dua arah (`POST /api/sync/reconcile`) serta autentikasi SSO Web (`/auth/sso/*`) dan Mobile API (`POST /api/v1/auth/sso-login` & `POST /api/sso-login`).

### Prinsip Penting
- **Role tetap 100% lokal (RBAC DokterAzra):** Main SSO tidak pernah menimpa role lokal (`doctor`, `ketua_ksm`, `manajer`, `direktur`, `admin`). User baru dari SSO masuk tanpa role (`SSO_DEFAULT_ROLE=`) hingga Admin menetapkan role-nya di menu **Manajemen User (`/dashboard/users`)**.
- **Password sinkron satu arah (SSO → DokterAzra):** Hash bcrypt ditarik otomatis dari Main SSO sehingga user tetap bisa login langsung lewat form `Username` & `Kata Sandi` di Web maupun Mobile Flutter.
- **Seeder bersih:** `php artisan db:seed` menyemai master RBAC (`RolePermissionSeeder`), data dokter (`database/data/doctors_master.json`), akun Admin utama RS Azra (`admin` / `admin@azra.com` yang otomatis *First Link* dengan Main SSO), dan workflow approval default (`ApprovalWorkflowSeeder`) — tanpa akun dummy staf lain.

### 1. Prasyarat di Main SSO
1. Daftarkan aplikasi DokterAzra di menu **SSO Clients** (`https://mainsso.devbyrifai.my.id/sso/clients`) dan simpan **Client ID** & **Client Secret**.
2. Isi **Redirect URI** persis sama dengan `.env`:
   - Lokal: `http://127.0.0.1:8000/auth/sso-callback`
   - Production: `https://<domain-dokterazra-prod>/auth/sso-callback`
3. Buka menu **Klien Sinkronisasi** (`https://mainsso.devbyrifai.my.id/sso/sync/clients`), aktifkan **Aktifkan Sinkronisasi**, lalu centang izin operasi (`can_create_users`, `can_update_users`, `can_delete_users`) sesuai kebijakan RS.

### 2. Konfigurasi `webapp/.env`

```env
SSO_BASE_URL=https://mainsso.devbyrifai.my.id
SSO_CLIENT_ID=<client_id_dari_sso>
SSO_CLIENT_SECRET=<client_secret_dari_sso>
SSO_REDIRECT_URI=http://127.0.0.1:8000/auth/sso-callback
SSO_SYNC_ENABLED=true
SSO_DEFAULT_ROLE=
```

*(Untuk Production, gunakan Client ID/Secret terpisah, pastikan `APP_ENV=production`, `APP_DEBUG=false`, serta `APP_URL` dan `SSO_REDIRECT_URI` memakai **HTTPS**.)*

### 3. Setup Sinkronisasi Awal

Jalankan di dalam folder `webapp/`:

```powershell
# 1. Jalankan migrasi & seeder (RBAC, master dokter, akun Admin utama, workflow)
php artisan migrate --seed
php artisan optimize:clear

# 2. Sinkronisasi awal secara bertahap (ulangi hingga push_ok=0, pull_diterapkan=0, konflik=0, gagal=0)
php artisan sso:sync --limit=25

# 3. (Opsional) Jika perlu memberi role Admin ke akun SSO tambahan lewat CLI:
php artisan sso:grant-admin username_admin_lain
```

### 4. Menjalankan Scheduler Sinkronisasi Otomatis (Wajib)

- **Lokal (Development):** buka terminal terpisah di dalam `webapp/`:
  ```powershell
  php artisan schedule:work
  ```
- **Server Linux (Production):** tambahkan cron job berikut agar `sso:sync` berjalan tiap menit:
  ```cron
  * * * * * cd /path/to/MobileAppDokterAzra/webapp && php artisan schedule:run >> /dev/null 2>&1
  ```

---

## Pengujian & Verifikasi

- **Laravel (PHPUnit)**:
  ```powershell
  cd webapp
  php artisan test
  ```
- **Flutter (Static Analysis)**:
  ```powershell
  cd mobileapp
  flutter analyze
  ```

---

## Dokumentasi Tambahan

- [Panduan Konteks Agen (`docs/AGENTS.md`)](docs/AGENTS.md)
- [Panduan Proyek (`docs/CLAUDE.md`)](docs/CLAUDE.md)
- [Kontrak API (`docs/api-contracts/`)](docs/api-contracts/)
