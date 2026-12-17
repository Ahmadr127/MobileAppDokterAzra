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
