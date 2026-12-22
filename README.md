# DokterAzra — Sistem Terpadu Pengajuan Cuti & Operasional Dokter RS Azra Bogor

**DokterAzra** adalah platform terintegrasi berbasis Web dan Mobile untuk mengelola pengajuan cuti praktik dokter, penunjukan dokter pengganti satu KSM (Kelompok Staf Medis), alur persetujuan berjenjang (*approval workflow*), pelaporan periodik, audit log, serta pusat notifikasi (termasuk push notification **Firebase Cloud Messaging / FCM**) di **Rumah Sakit Azra Bogor**.

Seluruh klien (**Portal Web Dokter**, **Web Dashboard Operasional**, dan **Aplikasi Mobile Flutter**) terhubung ke satu backend Laravel dan basis data terpusat melalui REST API `/api/v1` dengan autentikasi token **Laravel Sanctum**.

---

## 1. Ringkasan Proyek

### Tujuan & Masalah yang Diselesaikan
Sebelumnya, pengajuan cuti dokter, penunjukan dokter pengganti (Poli, IGD, Visite), serta persetujuan berjenjang antar KSM dan manajemen dilakukan secara manual sehingga rawan bentrok jadwal pengganti, lambatnya pelacakan status persetujuan, dan sulitnya rekapitulasi laporan per periode.

**DokterAzra** menyelesaikan masalah tersebut dengan:
- **Validasi Bentrok Otomatis**: Mencegah pengajuan cuti pada tanggal yang bertabrakan dengan pengajuan aktif maupun tanggal ketika dokter sudah disetujui sebagai dokter pengganti dokter lain.
- **Alur Persetujuan Berjenjang & Dinamis**: Mendukung persetujuan berjenjang yang transparan sesuai peran (*Anggota KSM* vs *Ketua KSM*) dan dapat dikonfigurasi melalui menu **Workflow Approval**.
- **Sinkronisasi Web & Mobile**: Tampilan, alur kerja, format tanggal (`dd MMM yyyy`), dan hak akses RBAC disinkronkan antara Web App dan Mobile App Flutter.

### Fitur Utama

#### Portal Dokter (Web & Mobile Flutter)
- **Beranda Terpadu**:
  - Kartu pemberitahuan penunjukan sebagai dokter pengganti cuti (Poli, IGD, Visite).
  - Antrean persetujuan cuti anggota KSM (khusus **Ketua KSM**).
  - Kartu status pengajuan cuti **Menunggu Persetujuan** & akses cepat pengajuan cuti.
- **Pengajuan & Riwayat Cuti**:
  - Dua mode pemilihan tanggal: **Rentang Tanggal** dan **Pilih Pertanggal** (multi-tanggal).
  - Pemblokiran tanggal otomatis untuk jadwal cuti aktif dan tugas pengganti yang sudah disetujui.
  - Penunjukan dokter pengganti satu KSM (Poli, IGD, Visite) serta unggah lampiran bukti ke *private storage*.
  - Pembatalan pengajuan sebelum disetujui tahap pertama dan cetak **Surat Cuti PDF**.
- **Notifikasi & Akun**:
  - Pusat notifikasi per kategori, tandai sudah dibaca, push notification **FCM** (ketika pengajuan baru masuk ke Ketua KSM, Dokter Pengganti, dan Manajer), serta pengaturan skala font aplikasi di mobile.

#### Dashboard Operasional & Manajemen (Web & Mobile Flutter)
- **Ringkasan KPI & Toggle Ringkasan**: Seluruh halaman dashboard dilengkapi kartu statistik ringkasan dengan fitur **Tampilkan/Tutup Ringkasan** (*collapsible summary*).
- **Persetujuan Cuti Dokter**: Filter status (*Semua*, *Proses*, *Disetujui*, *Ditolak*, *Dibatalkan*), filter **KSM**, pencarian nama dokter, detail **Dokter Ketua KSM**, serta aksi **Setuju / Tolak**.
- **Laporan Cuti Dokter Per Periode**: Filter bulan / semua periode, status, **KSM**, pencarian dokter, rekapitulasi per dokter, ekspor **Cetak PDF**, dan **Export Excel**.
- **Manajemen Akses, Workflow & Audit**:
  - **Manajemen User**: Tambah/ubah user dengan pilihan **KSM terdaftar** untuk role Dokter/Ketua KSM, saran sandi awal (`rsazra`), serta *soft-delete* & *restore*.
  - **Manajemen Role**: Pengaturan permission granular per role (termasuk akses `audit_log:view`).
  - **Workflow Approval**: Konfigurasi langkah dan role penyetuju cuti secara dinamis.
  - **Audit Log**: Pencatatan aktivitas sistem, filter aksi/target, dan pelacakan aktor.

### Peran Pengguna (RBAC) & Alur Persetujuan

| Peran | Akses Utama |
| --- | --- |
| **Dokter (`doctor`)** | Mengajukan cuti, memantau status, mencetak surat cuti PDF, menerima penunjukan pengganti |
| **Ketua KSM (`ketua_ksm`)** | Seluruh akses Dokter + menyetujui/menolak tahap 1 pengajuan cuti anggota KSM-nya |
| **Manajer (`manajer`)** | Dashboard persetujuan final cuti dokter & laporan cuti |
| **Direktur (`direktur`)** | Dashboard pemantauan cuti dokter & laporan cuti (*monitoring-only*, tanpa aksi approval) |
| **Admin (`admin`)** | Manajemen User, Role/Permission RBAC, Workflow Approval, Audit Log, & laporan |

**Alur Persetujuan Cuti:**
- **Anggota KSM**: `Ketua KSM` → `Manajer` → `Disetujui`
- **Ketua KSM**: langsung ke `Manajer` → `Disetujui`

---

## 2. Instalasi & Konfigurasi

### Prasyarat & Tech Stack
- **Backend & Web (`webapp/`)**:
  - PHP `>= 8.3`, Composer, Node.js & npm
  - Laravel Framework `^13.17`, Laravel Sanctum, `barryvdh/laravel-dompdf` `^3.1`
  - Tailwind CSS & Vite
  - Database PostgreSQL / MySQL (atau SQLite untuk pengujian)
- **Mobile (`mobileapp/`)**:
  - Flutter SDK & Dart SDK `^3.13.5`
  - `firebase_core` `^5.3.0`, `firebase_messaging` `^17.2.0`, `cupertino_icons` `^1.0.8`

### Setup Web App & API (`webapp/`)

```powershell
cd webapp
composer install
copy .env.example .env
php artisan key:generate
```

Atur variabel lingkungan penting di `webapp/.env`:

```env
APP_URL=http://localhost:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=dokterazra_db
DB_USERNAME=root
DB_PASSWORD=

# Firebase Cloud Messaging (opsional, untuk push notification mobile)
FCM_ENABLED=true
FIREBASE_CREDENTIALS=storage/app/firebase/firebase-auth.json
```

> **Catatan Keamanan**: Jangan pernah meng-commit file `.env`, `storage/app/firebase/firebase-auth.json`, atau `google-services.json` yang berisi kredensial privat ke repositori Git.

Jalankan migrasi, seeder, dan build aset frontend:

```powershell
php artisan migrate --seed
npm install
npm run build
```

### Setup Mobile App (`mobileapp/`)

```powershell
cd mobileapp
flutter pub get
```

Jika menggunakan FCM pada build Android, pastikan `mobileapp/android/app/google-services.json` sudah tersedia secara lokal sesuai proyek Firebase Anda.

---

## 3. Cara Pakai

### Menjalankan Backend & Web App

- **Akses lokal (browser laptop & Android Emulator)**:
  ```powershell
  cd webapp
  php artisan serve
  ```
- **Akses dari HP fisik di jaringan Wi-Fi yang sama**:
  ```powershell
  cd webapp
  php artisan serve --host=0.0.0.0 --port=8000
  ```

### Menjalankan & Build Mobile App Flutter

- **Android Emulator** (default mengarah ke `http://10.0.2.2:8000/api/v1`):
  ```powershell
  cd mobileapp
  flutter run
  ```
- **Build APK Release untuk HP Fisik** (arahkah `API_BASE_URL` ke IP lokal laptop atau domain HTTPS server):
  ```powershell
  cd mobileapp
  flutter build apk --release --dart-define=API_BASE_URL=http://192.168.1.25:8000/api/v1
  ```
  Output APK berada di `mobileapp/build/app/outputs/flutter-apk/app-release.apk`.

### Alur Kerja Singkat
1. **Dokter** masuk melalui Portal Web atau Mobile App, membuka menu **Cuti → Ajukan Cuti**, memilih mode tanggal (*Rentang Tanggal* atau *Pilih Pertanggal*), memilih kategori alasan, menunjuk dokter pengganti satu KSM (Poli, IGD, Visite), lalu mengirim pengajuan.
2. **Ketua KSM** (untuk anggota KSM) menerima notifikasi, meninjau pengajuan di Beranda atau Dashboard, lalu menyetujui/menolak tahap 1.
3. **Manajer** melakukan persetujuan final pada Dashboard → **Persetujuan Cuti Dokter**.
4. Setelah berstatus **Disetujui**, tanggal cuti dan tugas dokter pengganti terkunci, dan dokter dapat mengunduh **Surat Cuti PDF**. Admin/Manajer/Direktur dapat memantau dan mengekspor laporan di **Laporan Cuti Dokter** (PDF / Excel).

### Pengujian & Verifikasi

```powershell
# Backend & Web (PHPUnit)
cd webapp
php artisan test

# Mobile Flutter (Static Analysis)
cd mobileapp
flutter analyze --no-pub
```

---

## 4. Struktur & Manifes File

```text
DokterAzra/
├── webapp/                         # Backend & Web App Laravel (Portal Dokter, Dashboard, API /api/v1)
│   ├── app/
│   │   ├── Enums/                  # UserRole, PermissionName, LeaveStatus, dll.
│   │   ├── Http/Controllers/       # Auth, Doctor (Portal), Dashboard (Web), Api/V1 (Mobile API)
│   │   ├── Models/                 # User, Doctor, LeaveRequest, Role, Permission, AuditLog, dll.
│   │   └── Services/               # LeaveApprovalService, FcmService, AuditLogger, dll.
│   ├── config/                     # Konfigurasi aplikasi Laravel
│   ├── database/                   # Migrations, Seeders, Factories
│   ├── resources/views/            # Blade templates (autentikasi/, dokter/, dasbor/, pdf/, components/)
│   ├── routes/                     # web.php & api.php
│   ├── storage/                    # Logs, cache, lampiran privat, & firebase credentials (ignored)
│   └── tests/                      # Feature & Unit tests (PHPUnit)
│
├── mobileapp/                      # Aplikasi Mobile Flutter (Android / iOS)
│   ├── android/                    # Konfigurasi Gradle & Android manifest
│   ├── assets/images/              # Logo & aset gambar aplikasi
│   ├── lib/
│   │   ├── core/                   # Fondasi aplikasi: bloc/, constants/, navigation/, network/, routes/, services/, storage/, theme/, utils/, widgets/
│   │   ├── features/               # Modul fitur terpisah: auth/, beranda/, cuti/, dashboard/, jasmed/, notification/, pasien/, profile/
│   │   └── main.dart               # Entry point aplikasi Flutter
│   └── test/                       # Widget & unit tests Flutter
│
├── docs/                           # Dokumentasi internal proyek
│   ├── api-contracts/              # Spesifikasi kontrak REST API
│   ├── AGENTS.md                   # Panduan konteks & konvensi pengembangan
│   └── CLAUDE.md                   # Panduan arsitektur & aturan proyek
│
├── .gitignore                      # Aturan ignore root (IDE, OS, secret, build artifacts)
└── README.md                       # Dokumentasi utama proyek
```

---

## 5. Kontribusi & Lisensi

### Aturan Pull Request & Pengembangan
- Gunakan branch fitur/pengembangan tersendiri (mis. `dev-<nama>` atau `feat/<topik>`), jangan langsung *force push* ke `main`.
- Pastikan seluruh perubahan mengikuti konvensi kode yang ada dan lolos verifikasi sebelum PR:
  - `webapp`: `php artisan test` lulus tanpa error.
  - `mobileapp`: `flutter analyze --no-pub` bersih tanpa error/warning.
- Jangan sertakan kredensial, file `.env`, file kunci Firebase, atau artefak build (`vendor/`, `node_modules/`, `build/`) di dalam commit.

### Kode Etik & Kontak
- Jaga kerahasiaan data internal rumah sakit, kredensial akun, dan privasi data dokter/pasien selama pengembangan maupun pengujian.
- Untuk pertanyaan teknis atau koordinasi pengembangan, hubungi tim pengembang IT **RS Azra Bogor** melalui repositori GitHub proyek ini.

### Hak Cipta & Lisensi
- Proyek ini dikembangkan untuk kebutuhan internal operasional **Rumah Sakit Azra Bogor**.
- Framework dasar Laravel berlisensi **MIT License**; seluruh logika bisnis, aset, dan dokumentasi khusus RS Azra Bogor dilindungi hak cipta internal instansi.

---

## 6. Catatan Perubahan & Troubleshooting

### Catatan Perubahan (Changelog Ringkas)
- **Manajemen User & KSM**: Penggantian input spesialis menjadi dropdown **KSM terdaftar** untuk peran Dokter & Ketua KSM, saran kata sandi awal `rsazra`, serta penggabungan total & filter **Dokter** (Anggota KSM + Ketua KSM).
- **Dashboard & UI/UX**: Fitur **Tampilkan/Tutup Ringkasan** tersedia di seluruh halaman dashboard Web & Mobile, penyesuaian warna tombol aksi (`#007774` / `#094745`), tombol keluar berwarna merah, dan penataan ulang kartu ringkasan Laporan Cuti.
- **Pengajuan & Laporan Cuti**: Dukungan pengajuan **Rentang Tanggal** & **Pilih Pertanggal**, pemblokiran tanggal dokter pengganti yang sudah disetujui, informasi Ketua KSM pada detail cuti, format tanggal seragam (`31 Des 2026`), serta ekspor **PDF & Excel**.
- **Audit Log, FCM & Arsitektur Mobile**: Penambahan halaman & permission **Audit Log**, integrasi **Firebase Cloud Messaging (FCM)**, serta pemisahan arsitektur Flutter ke `core/` dan `features/` yang aman untuk skala font besar.

### Troubleshooting Umum

| Masalah | Penyebab Umum | Solusi |
| --- | --- | --- |
| HP fisik gagal terhubung ke API lokal | Server hanya listen di `127.0.0.1` atau salah `API_BASE_URL` | Jalankan `php artisan serve --host=0.0.0.0 --port=8000`, lalu build APK dengan `--dart-define=API_BASE_URL=http://<IP-LAPTOP>:8000/api/v1` |
| Perubahan tampilan Blade tidak muncul | Cache view Laravel masih tersimpan | Jalankan `php artisan view:clear` di dalam folder `webapp/` |
| Notifikasi FCM tidak terkirim dari backend | `FIREBASE_CREDENTIALS` belum ada atau `FCM_ENABLED=false` | Pastikan file service account JSON ada di `webapp/storage/app/firebase/firebase-auth.json` dan `FCM_ENABLED=true` di `.env` |
| `git push` menampilkan `Everything up-to-date` | Perubahan belum di-commit atau berada di branch berbeda | Cek `git status` dan `git branch`, lalu lakukan `git add`, `git commit`, dan `git push origin <nama-branch>` |
| Error `php artisan test` karena database | Database test belum tersedia atau konfigurasi `phpunit.xml` | Pastikan konfigurasi koneksi database test pada `webapp/phpunit.xml` sesuai dengan database lokal yang aktif |
