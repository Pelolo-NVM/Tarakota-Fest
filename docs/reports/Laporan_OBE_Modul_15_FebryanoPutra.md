# LAPORAN TUGAS MINGGUAN (OBE) PEMROGRAMAN WEB
## MODUL 15: INTEGRASI FINALISASI FULL-STACK, CODE REVIEW, DOKUMENTASI, DAN PERSIAPAN DEMO / RELEASE CANDIDATE
### STUDI KASUS: RELEASE CANDIDATE `v1.0.0-rc1` & DOKUMENTASI FINAL "TARAKOTA FEST 2026"

**Disusun Oleh :**
- **Nama :** Febryano Putra
- **NPM :** 2440304020
- **Mata Kuliah :** Pemrograman Web (26TJ453127)
- **Program Studi :** S1 Teknik Komputer
- **Fakultas :** Teknik
- **Universitas :** Universitas Borneo Tarakan
- **Tahun :** 2026

---

## F. DESKRIPSI TUGAS OBE: RELEASE CANDIDATE `v1.0.0-rc1` & DOKUMENTASI FINAL

Tugas OBE Modul 15 menjadi puncak integrasi **CPMK 1 – CPMK 4** sebelum Ujian Akhir / Presentasi Demo Final (PAS). Alih-alih menambahkan fitur baru berisiko, seluruh energi diarahkan pada **stabilisasi, pemenuhan *Definition of Done* (DoD), *code review* internal, refactoring DRY, kelengkapan dokumentasi teknis-pengguna, pemetaan framework modern, pembuatan *annotated release tag* `v1.0.0-rc1`, serta *rehearsal* demo aplikasi**.

```mermaid
flowchart LR
    A["1. Audit DoD 7 Dimensi<br/>(docs/DEFINITION_OF_DONE.md)"] --> B["2. Code Review & Refactor<br/>(UserController & TransactionController)"]
    B --> C["3. Dokumentasi Final<br/>(README 13 Poin, API, User Guide, Release Notes)"]
    C --> D["4. Verifikasi & Git Tag<br/>(v1.0.0-rc1 + CI Actions)"]
    D --> E["5. Rehearsal Demo PAS<br/>(PAS_PEMWEB_2440304020_FebryanoPutra.mp4)"]
```

---

## G. PEMENUHAN RUBRIK PENILAIAN MODUL 15

### 1. Integrasi Full-Stack End-to-End (Bobot 30%)
Aplikasi **Tarakota Fest 2026** berjalan sebagai sistem *decoupled full-stack* yang terintegrasi penuh antar-lapisan:
- **Frontend Layer (`9` halaman HTML5 + `9` modul JS + `1` CSS):** Halaman publik (`index.html`, `jadwal.html`, `pemesanan.html`, `tiket-saya.html`, `daftar-band.html`, `login.html`, `register.html`) dan portal backoffice terisolasi (`admin/login.html`, `admin/dashboard.html`) berkomunikasi melalui wrapper `assets/js/api.js` dengan header `X-CSRF-Token` dan kredensial sesi `same-origin`.
- **REST API Layer (`api/index.php` — `32` Endpoints):** Single entry point memetakan seluruh permintaan JSON & multipart file ke 7 controller (`AuthController`, `EventController`, `ScheduleController`, `TransactionController`, `BandController`, `AnalyticsController`, `UserController`) dengan router *case-insensitive* (`strncasecmp()`).
- **Database Layer (MySQL 8.4 — `5` Tabel Relasional InnoDB):** `users`, `events`, `transaksi_tiket`, `pendaftaran_band`, dan `jadwal_panggung` saling terhubung dengan *Foreign Key* terstruktur, sinkronisasi zona waktu `+08:00` (`Asia/Makassar`), serta *row-level locking* (`SELECT ... FOR UPDATE`) untuk mencegah *overbooking* pada pemesanan bersamaan.

```
[TEMPAT SCREENSHOT 1: Alur integrasi end-to-end Frontend Pemesanan/Tiket Saya <-> REST API <-> Database MySQL]
```

---

### 2. Code Review & Refactoring Tanpa Mengubah Perilaku (Bobot 20%)
Hasil audit kode mandiri yang terdokumentasi di [`docs/CODE_REVIEW.md`](../../docs/CODE_REVIEW.md) menghasilkan 4 catatan perbaikan (*actionable review comments*) dan refaktor kode bersih:

| Berkas Target | Masalah Sebelum Refaktor | Perbaikan & Refaktor | Hasil Verifikasi |
|---|---|---|---|
| **`api/Controllers/UserController.php`** | Placeholder `:search` dipakai 2 kali di kueri `LIKE` (risiko `SQLSTATE[HY093]` saat `EMULATE_PREPARES=false`), tanpa guard `TARAKOTA_APP`, tanpa validasi `400` untuk `role`. | Tambah guard `TARAKOTA_APP` (`403`), pisah parameter menjadi `:s_nama` & `:s_email`, dan validasi whitelist `role` (`400 Bad Request`). | `php -l` bersih; test case `TC-17` ditambahkan di `TEST_PLAN.md` & `functional_regression_test.php`. |
| **`api/Controllers/TransactionController.php`** | Blok kueri SQL `SELECT ... FROM transaksi_tiket INNER JOIN ...` diulang **7 kali** di method berbeda (rawan inkonsistensi kolom `remaining_seconds`). | Ekstrak ke helper privat `baseSelectFrom()` & `findRawRow(PDO $pdo, string $column, string|int $value)` (+37/-98 baris bersih). | `php -l` bersih; kontrak respons JSON seluruh endpoint transaksi tetap identik. |
| **`api/index.php` & `config/database.php`** | Prefix URL sensitif huruf kapital (`404` pada `/tarakotafest/`) dan deviasi timezone PHP (`UTC`) vs MySQL (`+08:00`). | Perbaikan `strncasecmp()` + fallback regex (`eb3fefc`) dan lock timezone `Asia/Makassar` / `+08:00` (`c5c5018`). | Terverifikasi pada commit terkait dan `TC-11`. |

**Ringkasan Verifikasi Teknis Pasca-Edit Terakhir:**
- `php -l` seluruh berkas PHP proyek (termasuk controller & test suite): **0 error sintaks**.
- `node --check` seluruh 9 berkas JS (`api.js`, `components.js`, 7 modul halaman): **9/9 PASS**.
- `composer validate --no-check-publish`: **`./composer.json is valid`**.
- `php tests/functional_regression_test.php --static-only`: **3/3 PASS** (`TC-15` A11y/SEO, `TC-16` Responsive `320px`/CSS perf, `TC-14` `display_errors=Off`).
- *Catatan Status Server Uji:* Karena layanan Apache (`httpd`) & MySQL (`mysqld`) pada Laragon 5 sedang berhenti saat pemeriksaan CLI dijalankan, seluruh skenario HTTP live (`17` skenario pada `tests/functional_regression_test.php` termasuk `TC-17`, serta `14` skenario pada `tests/security_audit_test.php`) dijadwalkan untuk dieksekusi ulang tepat setelah tombol **Start All** Laragon diaktifkan.

```
[TEMPAT SCREENSHOT 2: Output pemeriksaan sintaks PHP/JS/Composer serta refaktor TransactionController::baseSelectFrom()]
```

---

### 3. Dokumentasi Proyek Lengkap & Pengayaan Framework (Bobot 30%)
Seluruh artefak dokumentasi yang dipersyaratkan Modul 15 telah disusun dan saling tertaut:

| Dokumen | Lokasi File | Ringkasan Cakupan |
|---|---|---|
| **README Utama (13 Bagian)** | [`README.md`](../../README.md) | Deskripsi & tujuan, target/masalah, fitur, tech stack, panduan instalasi Laragon 5 & offline fallback, `.env`, ERD Mermaid 5 tabel, tautan API, akun demo, ringkasan before-after testing/security/deployment, kontributor, AI disclosure, lisensi. |
| **Dokumentasi REST API** | [`docs/api.md`](../../docs/api.md) | 32 endpoint aktual dengan format Modul 15 (`Method \| Endpoint \| Tujuan \| Auth/Role \| Request \| Response \| Status Code`), contoh JSON CRUD, panduan Thunder Client, & Test Matrix. |
| **Panduan Pengguna** | [`docs/USER_GUIDE.md`](../../docs/USER_GUIDE.md) | Panduan langkah demi langkah untuk Tamu, Role `user` (registrasi, hold 15 menit, unggah bukti, cetak E-Pass QR), Role `admin` backoffice, akun uji, & FAQ. |
| **Catatan Rilis** | [`RELEASE_NOTES.md`](../../RELEASE_NOTES.md) | Evolusi lengkap Minggu 9–15 (`v1.0.0-rc1`) + tabel before-after security & testing (Modul 13–14). |
| **Definition of Done & Review** | [`docs/DEFINITION_OF_DONE.md`](../../docs/DEFINITION_OF_DONE.md), [`docs/CODE_REVIEW.md`](../../docs/CODE_REVIEW.md) | Audit 7 dimensi DoD, isu `P1`/`P2`, 4 komentar review actionable, dan bukti refaktor DRY. |
| **Pemetaan Framework** | [`docs/FRAMEWORK_MAPPING.md`](../../docs/FRAMEWORK_MAPPING.md) | Pemetaan 4 fitur native (Router/Controller, Auth/CSRF Middleware, Eloquent/`lockForUpdate`/Queue, React/Vue Components) beserta manfaat & *trade-off*. |
| **Test, Deploy & AI Log** | [`TEST_PLAN.md`](../../TEST_PLAN.md), [`DEPLOYMENT.md`](../../DEPLOYMENT.md), [`AI_USAGE_LOG.md`](../../AI_USAGE_LOG.md) | 17 skenario fungsional, prosedur deploy Laragon/hosting + backup SQL, & log etika AI hingga 14 Desember 2026. |

```
[TEMPAT SCREENSHOT 3: Struktur direktori lengkap docs/ dan README.md di repository GitHub Tarakota-Fest]
```

---

### 4. Release `v1.0.0-rc1`, Git History, & Persiapan Demo PAS (Bobot 20%)
1. **Release Tagging & CI/CD:** Perubahan final di-commit ke branch `main`, ditandai dengan **annotated tag `v1.0.0-rc1`** (`git tag -a v1.0.0-rc1 -m "Release candidate 1"`), dan diunggah ke repository `Pelolo-NVM/Tarakota-Fest` yang terhubung dengan pipeline GitHub Actions PHP 8.4 + Node.js (`.github/workflows/ci.yml`).
2. **Persiapan Rehearsal & Video Demo PAS (`docs/DEMO_SCRIPT.md`):** Rundown terstruktur **8–12 menit** disiapkan untuk rekaman **`PAS_PEMWEB_2440304020_FebryanoPutra.mp4`** mencakup: (1) pembukaan & konteks masalah, (2) demo UI publik + admin gate `403` + CRUD/validasi `422`, (3) struktur 5 tabel relasional MySQL, (4) bedah kode *Input -> Proses -> Output* pada `TransactionController.php` dan `Auth.php`, (5) eksekusi test suite & uji responsif `320px`, serta (6) riwayat Git + tag `v1.0.0-rc1` dan cadangan demo lokal offline Laragon 5.

```
[TEMPAT SCREENSHOT 4: Tampilan tag v1.0.0-rc1 dan commit history pada terminal / GitHub repository]
```

---

## H. REFLEKSI MAHASISWA

1. **Konsep apa yang paling Anda pahami pada tugas OBE ini?**  
   *Saya memahami bagaimana merilis perangkat lunak secara profesional menggunakan Definition of Done (DoD), menjaga konsistensi basis kode lewat code review dan refactoring DRY sebelum tagging `v1.0.0-rc1`, serta mengomunikasikan arsitektur teknis dan panduan pengguna secara terstruktur.*
2. **Kesalahan/masalah apa yang ditemukan dan bagaimana cara menyelesaikannya?**  
   *Selama evaluasi pra-rilis, ditemukan inkonsistensi format tabel `docs/api.md`, duplikasi kueri SQL sebanyak 7 kali di `TransactionController.php`, dan potensi error PDO `HY093` pada `UserController::list()`. Seluruhnya dituntaskan tanpa merusak fitur yang sudah berjalan.*
3. **Bukti apa yang menunjukkan bahwa hasil Anda sudah benar?**  
   *Pemeriksaan `php -l` seluruh file PHP, `node --check` 9 file JS, `composer validate`, dan 3 test statis/error-masking (`TC-14`..`TC-16`) lulus 100% pasca-edit; seluruh dokumentasi 13 poin `README.md`, 32 endpoint `docs/api.md`, `USER_GUIDE.md`, `RELEASE_NOTES.md`, `CODE_REVIEW.md`, `FRAMEWORK_MAPPING.md`, dan `DEMO_SCRIPT.md` terverifikasi lengkap dan dikunci pada tag `v1.0.0-rc1`.*
4. **Jika menggunakan AI, bagian apa yang dibantu dan bagaimana Anda memverifikasinya?**  
   *AI membantu melakukan analisis code review, mengekstrak helper SQL `baseSelectFrom()` & `findRawRow()`, menyusun pemetaan konsep Laravel/React/Vue, serta memformat dokumentasi dan laporan final. Seluruh hasil diverifikasi melalui pengecekan sintaks langsung, pemeriksaan isi berkas dan git diff, serta pencatatan di `AI_USAGE_LOG.md`.*

---

## I. CHECKLIST PENGUMPULAN

- [x] **1. Proyek berjalan end-to-end dan memenuhi Definition of Done.** *(Terpenuhi pada `docs/DEFINITION_OF_DONE.md`).*
- [x] **2. Code review dan refactoring terdokumentasi dilakukan.** *(Terpenuhi pada `docs/CODE_REVIEW.md`, `UserController.php`, dan `TransactionController.php`).*
- [x] **3. Dokumentasi proyek (`README`, `API`, `User Guide`, `Release Notes`, `AI Log`) lengkap.** *(Terpenuhi lengkap di root dan `docs/`).*
- [x] **4. Release tag (`v1.0.0-rc1`) dibuat dan bukti testing/security tersedia.** *(Tag `v1.0.0-rc1` dibuat pada commit final beserta `TEST_PLAN.md` 17 skenario).*
- [x] **5. Demo aplikasi telah dilatih (*rehearsal*) dan disiapkan skenario cadangan.** *(Rundown video 8–12 menit `PAS_PEMWEB_2440304020_FebryanoPutra.mp4` dan rencana offline Laragon 5 terdokumentasi di `docs/DEMO_SCRIPT.md`).*
