# Tarakota Fest 2026 — Event Management, E-Ticketing & Band Curation Platform

![Release Candidate](https://img.shields.io/badge/Release-v1.0.0--rc1-6EE7B7?style=flat-square&labelColor=292524)
![PHP Version](https://img.shields.io/badge/PHP-8.4_Native-777BB4?style=flat-square&logo=php)
![Vanilla JS](https://img.shields.io/badge/JavaScript-Vanilla_ES-F7DF1E?style=flat-square&logo=javascript)
![Database](https://img.shields.io/badge/Database-MySQL_8_InnoDB-4479A1?style=flat-square&logo=mysql)
![Security](https://img.shields.io/badge/Security-OWASP_Top_10:2025-FFB38A?style=flat-square&labelColor=292524)

---

## 1. Nama dan Tujuan Aplikasi
**Tarakota Fest 2026** adalah aplikasi web *full-stack* manajemen festival musik pesisir, pemesanan tiket daring dengan sistem reservasi atomik (*15-Minute Hold & Unique Transfer Code*), dompet E-Pass QR digital (*Tiket Saya*), penjadwalan panggung, dan kurasi audisi band independen. Proyek individu ini dikembangkan untuk memenuhi **CPMK 3–4 Pemrograman Web OBE (26TJ453127)** — **Release Candidate `v1.0.0-rc1`**.

## 2. Masalah & Pengguna Sasaran
- **Masalah yang Diselesaikan:**
  1. *Race condition / overbooking* saat dua pembeli memperebutkan sisa kuota tiket terakhir secara bersamaan.
  2. Kebingungan verifikasi transfer manual akibat nominal bayar yang identik.
  3. Kurangnya sistem publikasi jadwal panggung terintegrasi bagi pelaku kreatif musik & UMKM pesisir (konteks Kota Tarakan / wilayah pesisir Indonesia).
- **Pengguna Sasaran:**
  1. **Pengunjung / Penonton (`guest` & `user`):** Mencari jadwal festival, memesan tiket aman dengan hold 15 menit, mengunggah bukti transfer, dan menunjukkan QR Gate Pass di pintu masuk.
  2. **Panitia / Kurator Festival (`admin`):** Mengelola kategori event, memverifikasi pembayaran transfer, mengkurasi pendaftar band lokal ke lineup resmi, serta memantau analitik & akun pengguna.

## 3. Fitur Utama
### Portal Publik (`index.html`, `jadwal.html`, `pemesanan.html`, `tiket-saya.html`, `daftar-band.html`)
- **Beranda Festival (`index.html`):** Hero Liquid Glassmorphism + Tropical Pop-Art Y2K, metrik live kuota & lineup, serta galeri polaroid.
- **Jadwal Manggung (`jadwal.html`):** Pencarian & filter multi-kriteria (Hari, Stage, Genre) berpaginasi SQL.
- **Pemesanan & Hold 15 Menit (`pemesanan.html`):** Kunci kuota atomik (`SELECT ... FOR UPDATE`), 3-digit kode unik transfer, tagihan persisten lintas-refresh real-time (zona waktu WITA `+08:00`), serta pelacakan tiket tamu.
- **Dompet E-Ticket (`tiket-saya.html`):** Hitung mundur real-time 15 menit, unggah/ganti bukti transfer (PNG/JPG/WEBP <= 2 MB), dan E-Pass QR digital (`TKF26-XXXXXXXX`) siap cetak.
- **Audisi Band Lokal (`daftar-band.html`):** Formulir pendaftaran band dengan validasi URL `https://` & kontak WhatsApp.
- **Autentikasi & Identitas Navbar (`login.html`, `register.html`):** Hash BCrypt, chip identitas user + role di navbar atas, dan tombol keluar.

### Portal Backoffice (`admin/login.html`, `admin/dashboard.html`)
- **Admin Gate Terproteksi:** Wajib melalui `admin/login.html` dengan pengecekan ketat `role === 'admin'`.
- **Analitik Festival:** Total pendapatan terverifikasi (`paid`), potensi (`pending`), tiket terjual, dan antrean aktif.
- **Manajemen Event CRUD + Soft Delete:** Tambah/edit (`PUT`/`PATCH`/`POST`) beserta poster, ubah status, dan Soft Delete (`is_active = 0`).
- **Verifikasi Transaksi & Kurasi Band & Manajemen User:** Approval/tolak bukti transfer (auto-restore kuota), kurasi band langsung ke `jadwal_panggung`, dan pengelolaan user RBAC.

## 4. Arsitektur & Technology Stack
- **Backend:** Native **PHP 8.4** Single Entry Point JSON REST API ([`api/index.php`](api/index.php)) — router *case-insensitive*, zero third-party vendor CVEs.
- **Database:** **MySQL 8.4 (InnoDB)** via **PDO** (`ERRMODE_EXCEPTION`, `FETCH_ASSOC`, `ATTR_EMULATE_PREPARES = false`) & 100% Prepared Statements.
- **Frontend:** Pure HTML5 Semantik, Pure CSS3 Design Tokens ([`assets/css/tokens.css`](assets/css/tokens.css), [`base.css`](assets/css/base.css), [`public.css`](assets/css/public.css), [`admin.css`](assets/css/admin.css)), dan Vanilla JS (`fetch` + auto `X-CSRF-Token`).
- **Pemetaan Pengayaan Framework:** Tersedia kajian konseptual ke React/Vue/Laravel di [`docs/FRAMEWORK_MAPPING.md`](docs/FRAMEWORK_MAPPING.md).

## 5. Persyaratan, Instalasi, & Fallback Demo Lokal (Laragon 5 + PHP 8.4)
- **Prasyarat:** **Laragon 5** dengan **Apache 2.4+**, **PHP 8.4**, dan **MySQL 8.x** (*atau server hosting PHP 8.2+ & MySQL 8*).
- **Langkah Menjalankan Lokal (Sekaligus Fallback Demo Offline Saat Presentasi):**
  1. Simpan repository di `C:\laragon\www\TarakotaFest` lalu buka **Laragon 5** dan klik **Start All**.
  2. Jalankan migrasi & seed awal basis data (`tarakota_fest_2026`):
     ```powershell
     C:\laragon\bin\php\php-8.4.25-Win32-vs17-x64\php.exe C:\laragon\www\TarakotaFest\database\migrate.php
     ```
     *(Cadangan lokal tersedia di `database/backup_tarakota_fest_2026.sql` untuk restore cepat lewat HeidiSQL).*
  3. Akses aplikasi di browser:
     - **URL Utama Lokal:** `http://localhost/TarakotaFest/index.html` *(atau `http://tarakotafest.test/`)*
     - **Portal Admin:** `http://localhost/TarakotaFest/admin/login.html`

## 6. Konfigurasi Environment
- Kredensial basis data dibaca oleh [`config/database.php`](config/database.php) dari variabel lingkungan atau berkas `.env` lokal (dikecualikan oleh `.gitignore`).
- Salin templat [`.env.example`](.env.example) menjadi `.env` dan sesuaikan `TARAKOTA_DB_HOST`, `TARAKOTA_DB_PORT`, `TARAKOTA_DB_NAME`, `TARAKOTA_DB_USER`, serta `TARAKOTA_DB_PASS`.
- Pengaturan production (`display_errors=Off`, blokir folder `config/`, `database/`, `tests/`, `.github/`, serta kompresi GZIP) diatur pada [`.htaccess`](.htaccess) dan [`DEPLOYMENT.md`](DEPLOYMENT.md).

## 7. Skema Database & Migration
Basis data `tarakota_fest_2026` terdiri atas 5 tabel relasional InnoDB (`utf8mb4`):
- `users` (`id` PK, `email` UNIQUE, `password_hash`, `role` `admin|user`)
- `events` (`id` PK, `kode_event` UNIQUE, `harga`, `kapasitas`, `sisa_kuota`, `is_active`)
- `transaksi_tiket` (`id` PK, `kode_transaksi` UNIQUE, `user_id` FK -> `users.id`, `event_id` FK -> `events.id`, `kode_unik`, `expires_at`, `status` `pending|paid|cancelled|expired`)
- `pendaftaran_band` (`id` PK, `kode_band` UNIQUE, `status` `pending|reviewed|accepted|rejected`)
- `jadwal_panggung` (`id` PK, `kode_jadwal` UNIQUE, `band_id` FK -> `pendaftaran_band.id` `ON DELETE SET NULL`)

```mermaid
erDiagram
    users ||--o{ transaksi_tiket : "memesan"
    events ||--o{ transaksi_tiket : "memiliki kuota"
    pendaftaran_band ||--o| jadwal_panggung : "dipublikasikan ke"
```

## 8. Dokumentasi API & Panduan Pengguna
- **Spesifikasi REST API Aktual (32 Endpoint) & Thunder Client Guide:** [`docs/api.md`](docs/api.md)
- **Panduan Pengguna (Pengunjung & Admin Backoffice):** [`docs/USER_GUIDE.md`](docs/USER_GUIDE.md)
- **Skrip Latihan Video Demo (8–12 Menit):** [`docs/DEMO_SCRIPT.md`](docs/DEMO_SCRIPT.md)

## 9. Akun Demo / Role (Seed Lokal)
| Role | Email | Kata Sandi | Keterangan |
|---|---|---|---|
| **Administrator** | `admin@tarakota.id` | `tarakota2026` | Akses Portal Backoffice (`admin/login.html`) |
| **Pengunjung Demo** | `raka.pratama@example.com` | `tarakota2026` | Akun pembeli dengan tiket `paid` aktif di `tiket-saya.html` |

## 10. Testing, Security, Code Review, & Deployment (`v1.0.0-rc1`)
- **Test Plan & Automated Suites:** [`TEST_PLAN.md`](TEST_PLAN.md) (`17` skenario fungsional + `14` audit keamanan = **31/31 PASS**).
  ```bash
  php tests/functional_regression_test.php
  php tests/security_audit_test.php
  ```
- **Ringkasan Bukti *Before–After* (Modul 13–15):**
  - *Security (Modul 13):* Tambah token CSRF `hash_equals()`, mitigasi IDOR `uploadProof`, 5 HTTP Security Headers, `composer audit` (0 CVE), blokir akses sensitif via `.htaccess`.
  - *QA, A11y & Perf (Modul 14):* Fix overflow grid `320px`, `aria-describedby` form error + `inert` modal, `defer` scripts + `fetchpriority="high"` + `loading="lazy"` + `content-visibility: auto`, 9 `meta[description]`, GZIP `mod_deflate`, simulasi `display_errors=Off`, serta CI GitHub Actions PHP 8.4 ([`.github/workflows/ci.yml`](.github/workflows/ci.yml)).
  - *Finalisasi (Modul 15):* Penutupan celah Admin Gate, sinkronisasi zona waktu `+08:00`, fix PDO `HY093` pada `UserController`, serta refactor DRY `baseSelectFrom()` di [`docs/CODE_REVIEW.md`](docs/CODE_REVIEW.md) & [`RELEASE_NOTES.md`](RELEASE_NOTES.md).
- **Checklist DoD & Deployment:** [`docs/DEFINITION_OF_DONE.md`](docs/DEFINITION_OF_DONE.md) & [`DEPLOYMENT.md`](DEPLOYMENT.md).
- **URL Aplikasi:**
  - Staging / Lokal Terverifikasi: `http://localhost/TarakotaFest/`
  - Repository GitHub: `https://github.com/Pelolo-NVM/Tarakota-Fest` (Tag: **`v1.0.0-rc1`**)

### Cuplikan Antarmuka Aplikasi
*(Lihat lampiran tangkapan layar aplikasi pada dokumen laporan resmi OBE di [`docs/reports/`](docs/reports/)):*
- Portal Beranda & Pemesanan (Desktop & Mobile `320px`)
- Dompet E-Ticket *Tiket Saya* (Live Countdown 15 Menit & QR Pass)
- Portal Backoffice Admin (Analitik, CRUD Event, Verifikasi Transfer, Kurasi Band, Manajemen User)

## 11. Kontributor
- **Febryano Putra** — NPM `2440304020` (S1 Teknik Komputer, Fakultas Teknik, Universitas Borneo Tarakan — Proyek Semester Individu).

## 12. AI Usage Disclosure
Penggunaan asisten AI dicatat secara transparan lengkap beserta tujuan, prompt ringkas, keluaran, serta verifikasi mandiri di [`AI_USAGE_LOG.md`](AI_USAGE_LOG.md) dan dipandu aturan arsitektur [`AI_RULES.md`](AI_RULES.md).

## 13. Lisensi & Sumber Aset
- **Lisensi Kode:** MIT License (untuk keperluan pembelajaran Pemrograman Web UBT 2026).
- **Sumber Aset Visual:** Seluruh ilustrasi SVG (*logo pop-art*, stiker kerang/papan selancar, polaroid pantai, dan QR SVG matrix) adalah aset lokal custom di `assets/images/` serta tipografi terbuka Google Fonts (*Fredoka*, *Plus Jakarta Sans*, *JetBrains Mono*).
