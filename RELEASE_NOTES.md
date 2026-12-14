# RELEASE NOTES — TARAKOTA FEST 2026 (`v1.0.0-rc1`)

Catatan rilis resmi ini merangkum seluruh evolusi proyek semester individu **Tarakota Fest 2026** dari **Minggu 9 hingga Minggu 15 (Release Candidate 1)** sesuai **Latihan E.3 & Tugas OBE Modul 15**.

---

## Ringkasan Versi Calon Rilis: `v1.0.0-rc1` (14 Desember 2026)

### 📅 Evolusi Mingguan (Minggu 9 – Minggu 15)

| Minggu / Modul | Milestone | Perubahan & Fitur Utama |
|---|---|---|
| **Minggu 9–10** *(Database & PDO)* | Fondasi Skema Relasional & Akses Data Aman | Perancangan ERD 5 tabel MySQL 8 InnoDB (`users`, `events`, `transaksi_tiket`, `pendaftaran_band`, `jadwal_panggung`), isolasi konfigurasi `.env` native via `config/database.php`, dan migrasi penuh ke PDO Prepared Statements (`EMULATE_PREPARES = false`). |
| **Minggu 11** *(CRUD Full-Stack)* | Arsitektur Decoupled REST API + UI Portal | Pemisahan total Frontend HTML5/CSS3/Vanilla JS dengan Backend REST API (`api/index.php`), implementasi CRUD lengkap Events (`GET`, `POST`, `PUT`, `PATCH`, `DELETE` Soft Delete), validasi server-side `400/404/422`, pagination, serta kurasi band terhubung ke jadwal panggung. |
| **Minggu 12** *(Auth, RBAC, & Wallet)* | Multi-Role Authentication & Standar Industri Ticketing | Penambahan registrasi & login BCrypt (`password_hash`/`password_verify`), sesi `HttpOnly` + `SameSite=Lax` + `session_regenerate_id(true)`, pemisahan Portal Admin (`/api/admin/login`), Two-Step Reservation Hold Timer **15 Menit**, **3-Digit Kode Unik**, auto-release kuota kedaluwarsa (`SELECT ... FOR UPDATE`), serta halaman **Tiket Saya** (`tiket-saya.html`) dengan Live QR Gate Pass. |
| **Minggu 13** *(Security Review)* | OWASP Top 10:2025 Remediation | Pembuatan branch `security-review`, implementasi CSRF token `random_bytes(32)` + header `X-CSRF-Token` (`hash_equals()`), mitigasi **IDOR** pada unggah bukti bayar, injeksi 5 HTTP Security Headers di `api/index.php`, penyusunan `composer.json` + `composer audit` (0 CVE), penguatan `.gitignore`, dan test suite keamanan `tests/security_audit_test.php`. |
| **Minggu 14** *(QA, Audit & Deploy)* | Quality Audit, 16-Case Test Plan, & CI/CD | Penyusunan `TEST_PLAN.md` & `tests/functional_regression_test.php`, perbaikan 5 isu A11y/Perf/SEO (`320px` safe grid, `aria-describedby`, modal `inert`, `defer`/`fetchpriority="high"`/`loading="lazy"`/`content-visibility`, `<meta name="description">`, `mod_deflate`/`mod_expires` di `.htaccess`), simulasi `display_errors=Off`, backup SQL lokal, panduan `DEPLOYMENT.md`, dan GitHub Actions CI PHP 8.4 (`.github/workflows/ci.yml`). |
| **Minggu 15 (`v1.0.0-rc1`)** *(Finalisasi & RC)* | Stabilisasi, Code Review, Refactor, & Dokumentasi Final | Penutupan celah Portal Admin Gate (`AuthController::session()`, `admin-login.js`, `#admin-shell` guard), sinkronisasi zona waktu WITA (`+08:00`) + persistensi tagihan 15 menit, perbaikan sinkronisasi `/api/my-tickets` & chip identitas navbar atas, perbaikan router case-insensitive `api/index.php` (`eb3fefc`), perbaikan bug PDO `HY093` pada `UserController`, refactor DRY helper `baseSelectFrom()` di `TransactionController`, serta dokumentasi lengkap (`README.md`, `USER_GUIDE.md`, `CODE_REVIEW.md`, `DEFINITION_OF_DONE.md`, `FRAMEWORK_MAPPING.md`, `DEMO_SCRIPT.md`) dan tag **`v1.0.0-rc1`**. |

---

## Ringkasan Bukti *Before–After* Security & Testing (Modul 13–14)

| Area | Sebelum Perbaikan | Perbaikan (*Remediation*) | Hasil Retest Setelah Perbaikan |
|---|---|---|---|
| **Admin Portal Gate & RBAC** | User biasa (`role: user`) yang sudah login dapat ter-redirect masuk ke shell `admin/dashboard.html`; viewer perlu dipastikan tidak dapat memanggil mutating endpoints. | `AuthController::session()` menegakkan role `admin` (`403` untuk `user`); `admin-login.js` tidak melompati halaman login; `Auth::requireRole(['admin'])` memblokir `DELETE/PATCH`. | `TC-03`, `TC-04`, & `security_audit_test.php` **PASS** (HTTP `403` untuk akses non-admin). |
| **CSRF & IDOR Protection** | Aksi mutasi admin belum terproteksi token CSRF per-sesi; pihak luar yang mengetahui kode transaksi berisiko menimpa bukti bayar. | Penambahan `Auth::csrfToken()` + header `X-CSRF-Token` + `hash_equals()`, serta verifikasi kepemilikan (`user_id` / `verifyEmail`) pada `uploadProof`. | Mutasi tanpa/forged token -> **HTTP 403**; unggah bukti pihak lain -> **HTTP 403** (**14/14 Security Tests PASS**). |
| **Ticketing Hold 15m & Wallet** | Selisih timezone PHP (`UTC`) vs MySQL (`+08:00`) membuat order langsung `expired`; tagihan hilang saat refresh; payload `/my-tickets` tidak cocok. | Lock zona waktu `Asia/Makassar` (`+08:00`), `DATE_ADD(NOW(), INTERVAL 15 MINUTE)`, persistensi bill di `tickets.js`, dan response `{ items: [...] }`. | `TC-11` **PASS** (`Order=201`, `remainingSeconds=900`, tampil real-time di *Tiket Saya*). |
| **A11y, SEO, Perf & `320px`** | Grid `300-320px` overflow di layar `320px`; modal tanpa `inert`; error form tanpa `aria-describedby`; tanpa `meta[description]`, `defer`, atau GZIP. | Grid `minmax(min(100%, 280px), 1fr)`, modal `inert` + `aria-describedby`, `defer`/`fetchpriority`/`loading="lazy"`, 9 `meta[description]`, & `.htaccess` `mod_deflate`. | `TC-15` & `TC-16` **PASS** (**0px overflow** di `320px`, parser non-blocking). |
| **Production Error Masking** | Pengujian error konfigurasi DB dan akses langsung ke file sensitif perlu dipastikan aman untuk rilis. | `ini_set('display_errors', '0')`, `php_flag display_errors Off`, dan blokir direktori `config/database/tests` di `.htaccess`. | `TC-14` **PASS** (`HTTP 500 JSON` generik tanpa stack trace/password; akses `config/database.php` -> **HTTP 403**). |
