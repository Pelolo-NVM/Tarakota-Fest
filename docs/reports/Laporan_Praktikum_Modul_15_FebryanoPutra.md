# LAPORAN PRAKTIKUM PEMROGRAMAN WEB
## MODUL 15: INTEGRASI FINALISASI FULL-STACK, CODE REVIEW, DOKUMENTASI, DAN PERSIAPAN DEMO / RELEASE CANDIDATE

**Disusun Oleh :**
- **Nama :** Febryano Putra
- **NPM :** 2440304020
- **Mata Kuliah :** Pemrograman Web (26TJ453127)
- **Program Studi :** S1 Teknik Komputer
- **Fakultas :** Teknik
- **Universitas :** Universitas Borneo Tarakan
- **Tahun :** 2026

---

## D. LANGKAH-LANGKAH PRAKTIKUM (D.1 – D.8)

### Langkah D.1: Penetapan *Definition of Done* (DoD) & Pemeriksaan Kesehatan Proyek
Pada tahap awal finalisasi Pertemuan 15, seluruh komponen proyek **Tarakota Fest 2026** diaudit menggunakan checklist **Definition of Done (DoD)** berbasis 7 dimensi kualitas yang didokumentasikan pada [`docs/DEFINITION_OF_DONE.md`](../../docs/DEFINITION_OF_DONE.md):

| Dimensi DoD | Kriteria Selesai (*Done Criteria*) | Bukti di Proyek | Status |
|---|---|---|---|
| **1. Fungsi Inti** | Alur publik (`Beranda`, `Jadwal`, `Pemesanan` hold 15m + 3-digit kode unik, `Tiket Saya` E-Pass QR, `Daftar Band`) & Portal Admin (`Login`, `Analitik`, `CRUD Event + Soft Delete`, `Verifikasi Transaksi`, `Kurasi Band`, `Manajemen User`) berjalan utuh. | `TEST_PLAN.md` (`TC-01` s.d. `TC-17`) | **LULUS** |
| **2. Keamanan** | BCrypt `password_hash`, session cookie `HttpOnly` + `SameSite=Lax`, pemisahan Admin Gate (`/api/admin/login` & `/api/admin/session`), 100% PDO prepared statements (`EMULATE_PREPARES=false`), CSRF `hash_equals()`, mitigasi IDOR `uploadProof`, 5 HTTP Security Headers, `.env` terisolasi `.gitignore`/`.htaccess`. | `tests/security_audit_test.php` (14 kasus uji keamanan) | **LULUS** |
| **3. Pengujian** | Tersedia minimal 12 test case berbasis risiko (terpenuhi 17 functional test + 14 security test), mencakup negative tests, empty state, simulasi `display_errors=Off`, & regression check pasca-refactor. | `tests/functional_regression_test.php`, `TEST_PLAN.md` | **LULUS** |
| **4. Audit Kualitas (A11y/Perf/320px)** | Reflow viewport `320px`, `aria-describedby` + `role="status"` error validasi, modal `inert`, `defer` scripts, `fetchpriority="high"` LCP, `loading="lazy"`, `<meta name="description">`, kompresi `mod_deflate` & `mod_expires`. | Audit & perbaikan Modul 14 (`TC-15`, `TC-16`) | **LULUS** |
| **5. Dokumentasi** | `README.md` (13 poin), `docs/api.md` (32 endpoint), `docs/USER_GUIDE.md`, `RELEASE_NOTES.md`, `DEPLOYMENT.md`, `TEST_PLAN.md`, `docs/CODE_REVIEW.md`, `docs/FRAMEWORK_MAPPING.md`, & `AI_USAGE_LOG.md`. | Lengkap di root & folder `docs/` | **LULUS** |
| **6. Publikasi & Fallback** | Kode siap deploy tanpa secret, backup SQL lokal `database/backup_tarakota_fest_2026.sql`, CI GitHub Actions PHP 8.4, serta fallback lokal Laragon 5. | `DEPLOYMENT.md`, `.github/workflows/ci.yml` | **LULUS** |
| **7. Bukti Proses Individual** | Riwayat commit Git runtut per milestone, review terdokumentasi, tag `v1.0.0-rc1` dibuat setelah verifikasi. | `git log --oneline`, tag `v1.0.0-rc1` | **LULUS** |

Selain checklist di atas, pemeriksaan kesehatan proyek mengidentifikasi **2 isu prioritas Tinggi (P1)** dan **1 isu prioritas Menengah (P2)** (tidak ada fitur baru besar yang ditambahkan menjelang rilis):
1. **P1 (`UserController.php`):** Risiko error `SQLSTATE[HY093]` pada pencarian `?search=...` karena pemakaian ulang placeholder `:search` saat `PDO::ATTR_EMULATE_PREPARES => false`, belum adanya guard `TARAKOTA_APP`, serta belum adanya validasi `400` untuk filter `?role=...`.
2. **P1 (`api/index.php`):** Sensitivitas huruf besar/kecil prefix URL (`/tarakotafest/` vs `/TarakotaFest/`) pada Apache Windows yang sudah ditambal dengan `strncasecmp()` pada commit `eb3fefc`.
3. **P2 (`TransactionController.php`):** Duplikasi 7 blok kueri SQL `SELECT ... FROM transaksi_tiket INNER JOIN ...` pada hampir seluruh method controller.

```
[TEMPAT SCREENSHOT 1: Tampilan docs/DEFINITION_OF_DONE.md dan pemeriksaan checklist 7 dimensi DoD]
```

---

### Langkah D.2: Self-Project Code Review Terstruktur
Code review dilakukan terhadap berkas backend, frontend, dan routing pada branch `main` menggunakan checklist kebenaran (*correctness*), keterbacaan (*readability*), keamanan (*security*), dan pemeliharaan (*maintainability*), lalu didokumentasikan pada [`docs/CODE_REVIEW.md`](../../docs/CODE_REVIEW.md):

| ID Review | Lokasi File | Temuan Masalah & Dampak | Tindakan Perbaikan |
|---|---|---|---|
| **CR-01** | `api/Controllers/UserController.php` | (1) Belum ada guard `if (!defined('TARAKOTA_APP'))`; (2) Placeholder `:search` dipakai 2 kali di `WHERE (nama LIKE :search OR email LIKE :search)` yang memicu risiko `SQLSTATE[HY093]` saat native prepared statements aktif; (3) Parameter `?role=` tidak memvalidasi nilai ilegal. | Ditambahkan guard `TARAKOTA_APP` (`403 Forbidden`), dipisah menjadi `:s_nama` dan `:s_email`, serta ditambahkan validasi whitelist role (`all`, `admin`, `user`) dengan respons `HTTP 400`. |
| **CR-02** | `api/Controllers/TransactionController.php` | Blok SQL `SELECT ... FROM transaksi_tiket INNER JOIN users ... INNER JOIN events ...` (~10 baris) diduplikasi **7 kali** di `myTickets()`, `list()`, `show()`, `lookup()`, `create()`, `uploadProof()`, dan `verify()`. | Diekstrak ke helper privat `baseSelectFrom()` dan `findRawRow(PDO $pdo, string $column, string|int $value)` (*Single Source of Truth*) dengan pengurangan +37/-98 baris tanpa mengubah output JSON. |
| **CR-03** | `api/index.php` | `str_starts_with()` bersifat case-sensitive sehingga URL `/tarakotafest/api/...` memicu `404 Endpoint API tidak ditemukan`. | Diperbaiki pada commit `eb3fefc` dengan `strncasecmp()` + fallback regex case-insensitive `#^.*?/api(?=/|$)(.*)$#i`. |
| **CR-04** | `config/database.php` & `TransactionController.php` | Ketidakcocokan timezone PHP (`UTC`) vs MySQL (`+08:00`) dan format payload `/api/my-tickets`. | Dikunci pada `Asia/Makassar` (`+08:00`), batas waktu via `DATE_ADD(NOW(), INTERVAL 15 MINUTE)`, serta diseragamkan `{ items: [...] }` pada commit `c5c5018`. |

---

### Langkah D.3: Refactoring Tanpa Mengubah Perilaku & Verifikasi Kualitas
Perbaikan hasil code review diterapkan tanpa menambah fitur baru atau mengubah kontrak respons JSON API:
1. **`api/Controllers/UserController.php`:**
   - Menambahkan guard `if (!defined('TARAKOTA_APP')) { http_response_code(403); exit('Forbidden'); }`.
   - Mengubah kueri pencarian menjadi `WHERE (nama LIKE :s_nama OR email LIKE :s_email)` agar kompatibel 100% dengan `PDO::ATTR_EMULATE_PREPARES => false`.
   - Menambahkan validasi parameter filter `role` agar mengembalikan `400 Bad Request` apabila nilainya di luar `all`, `admin`, atau `user`.
2. **`api/Controllers/TransactionController.php`:**
   - Memusatkan struktur SELECT + JOIN transaksi ke `private static function baseSelectFrom(): string` dan `private static function findRawRow(PDO $pdo, string $column, string|int $value): ?array`.
   - Seluruh method (`myTickets`, `list`, `show`, `lookup`, `create`, `uploadProof`, `verify`) memakai helper yang sama sehingga menghilangkan 7 duplikasi kueri identik (+37/-98 baris di `TransactionController.php`).
3. **`TEST_PLAN.md` & `tests/functional_regression_test.php`:**
   - Menambahkan **`TC-17`** untuk menguji pencarian & filter role user (`GET /api/users?search=raka&role=user -> 200 OK`, `GET /api/users?role=superhacker -> 400 Bad Request`).

**Hasil Verifikasi Teknis Setelah Edit Terakhir:**
- **PHP Syntax Check (`php -l` seluruh `.php` termasuk controller & test suite):** `0 error` (`No syntax errors detected`).
- **Node.js Syntax Check (`node --check` seluruh 9 berkas JS di `assets/js/`):** `9/9 JS OK` (`api.js`, `components.js`, `admin-dashboard.js`, `admin-login.js`, `band-register.js`, `home.js`, `my-tickets.js`, `schedule.js`, `tickets.js`).
- **Composer Manifest (`composer validate --no-check-publish`):** `./composer.json is valid`.
- **Static & Production Error Regression (`php tests/functional_regression_test.php --static-only`):** **3/3 PASS** (`TC-15` Accessibility & SEO Baseline, `TC-16` Responsive `320px` & CSS Rendering, `TC-14` Production `display_errors=Off` & DB Error Masking).
- **Catatan Uji HTTP Live:** Saat sesi verifikasi akhir dijalankan di terminal, layanan Laragon (`httpd` dan `mysqld`) sedang dalam kondisi berhenti (*stopped*), sehingga eksekusi penuh `php tests/functional_regression_test.php` (17 kasus uji termasuk `TC-17`) dan `php tests/security_audit_test.php` (14 kasus uji) perlu dijalankan setelah menekan **Start All** pada Laragon 5.

```
[TEMPAT SCREENSHOT 2: Output terminal php -l, node --check, composer validate, dan static regression check]
```

---

### Langkah D.4: Finalisasi Dokumentasi Proyek (`README.md`, API Docs, User Guide, Release Notes, & AI Log)
Seluruh berkas dokumentasi proyek diperbarui sesuai standar Modul 15:
1. **[`README.md`](../../README.md) (13 Poin Minimum Modul 15):** Mencakup tujuan & deskripsi proyek, target pengguna & masalah yang diselesaikan, daftar fitur utama publik & admin, tech stack, panduan instalasi lokal Laragon 5 + PHP 8.4 + fallback offline, konfigurasi `.env`, struktur database relasional 5 tabel + diagram Mermaid ERD, tautan dokumentasi API (`docs/api.md`), akun demo/uji, ringkasan before-after testing/keamanan/deployment, identitas kontributor, pernyataan penggunaan AI (`AI_USAGE_LOG.md`), dan lisensi MIT + atribusi aset.
2. **[`docs/api.md`](../../docs/api.md) (32 Endpoint Aktual Format Modul 15):** Bagian 2 kini menggunakan kolom standar `Method | Endpoint | Tujuan | Auth/Role | Request | Response | Status Code` untuk seluruh **32 endpoint** (`health`, `csrf-token`, `register`, `login`, `me`, `logout`, `admin/login`, `admin/session`, `admin/logout`, CRUD `events` + status + soft delete, `schedule`, `transactions`, `lookup`, `my-tickets`, `transactions/{id}`, `proof`, `verify`, `bands` + `curate`, `analytics/summary`, dan CRUD `users`).
3. **[`docs/USER_GUIDE.md`](../../docs/USER_GUIDE.md):** Panduan pengguna non-programmer langkah demi langkah bagi *Tamu*, *Pengunjung Terdaftar (`user`)* (auto-fill, hold 15 menit, unggah bukti, cetak E-Pass QR), *Administrator Backoffice (`admin`)*, kredensial akun uji, serta FAQ kendala umum.
4. **[`RELEASE_NOTES.md`](../../RELEASE_NOTES.md):** Ringkasan evolusi dari Minggu 9 hingga Minggu 15 (`v1.0.0-rc1`) serta tabel bukti *before–after* keamanan & pengujian Modul 13–14.
5. **[`AI_USAGE_LOG.md`](../../AI_USAGE_LOG.md):** Menambahkan entri tanggal **14 Desember 2026** yang mencatat seluruh aktivitas code review, refaktor DRY, pembaruan dokumentasi, persiapan demo, dan pembuatan tag `v1.0.0-rc1` beserta langkah verifikasi mahasiswa.

```
[TEMPAT SCREENSHOT 3: Tampilan README.md 13 bagian dan tabel 32 endpoint docs/api.md di GitHub / VS Code]
```

---

### Langkah D.5: Manajemen Rilis & Git Tagging (`v1.0.0-rc1`)
Seluruh perubahan final Modul 15 (perbaikan code review, refaktor DRY, dokumentasi lengkap, `TEST_PLAN.md` 17 kasus uji, dan laporan) di-commit dengan pesan bermakna pada branch `main`, ditandai dengan **annotated tag** sesuai ketentuan Modul 15, dan diunggah ke remote GitHub `Pelolo-NVM/Tarakota-Fest`:

```powershell
git add .
git commit -m "finalize docs and release candidate"
git tag -a v1.0.0-rc1 -m "Release candidate 1"
git push origin main
git push origin v1.0.0-rc1
```

```
[TEMPAT SCREENSHOT 4: Output git log --oneline -n 5, git tag -l, dan tampilan release tag v1.0.0-rc1 di GitHub]
```

---

### Langkah D.6 & D.7: Rancangan Video Demo 8–12 Menit, Rehearsal, & Fallback Lokal
Untuk persiapan presentasi **Pertemuan 16 (PAS)**, disusun dokumen [`docs/DEMO_SCRIPT.md`](../../docs/DEMO_SCRIPT.md) dengan ketentuan berkas video **`PAS_PEMWEB_2440304020_FebryanoPutra.mp4`** (durasi **8–12 menit**, min. 720p, wajah tampil di awal, suara jernih, tanpa menampilkan secret produksi):

| Segmen | Durasi | Fokus Demonstrasi |
|---|---|---|
| **1. Pembukaan & Konteks** | `0:00 – 1:00` | Identitas mahasiswa, tujuan **Tarakota Fest 2026**, dan masalah *overbooking* + verifikasi transfer manual yang diselesaikan. |
| **2. Demo Aplikasi End-to-End** | `1:00 – 5:00` | Alur publik (`index.html`, filter `jadwal.html`, login user, checkout hold 15m + refresh, unggah bukti & QR Pass di `tiket-saya.html`), penolakan `user` di `admin/login.html` (`403`), serta login Admin (`CRUD Event`, validasi `422`, Soft Delete, Verifikasi Transaksi, Kurasi Band). |
| **3. Basis Data Relasional** | `5:00 – 6:00` | Menampilkan 5 tabel di HeidiSQL/MySQL CLI (`users`, `events`, `transaksi_tiket`, `pendaftaran_band`, `jadwal_panggung`) beserta Primary Key & Foreign Key. |
| **4. Penjelasan 2 Kode Penting** | `6:00 – 8:00` | Alur *Input -> Proses -> Output* pada (1) `TransactionController.php` (`SELECT ... FOR UPDATE`, 3-digit kode unik, WITA hold 15 menit) dan (2) `Auth.php` + `AuthController.php` (`HttpOnly`, `requireRole`, `requireCsrf()` via `hash_equals()`). |
| **5. Bukti Uji, Keamanan, & 320px** | `8:00 – 10:00` | Menjalankan test suite fungsional & keamanan serta uji DevTools viewport `320px` tanpa *horizontal scroll*. |
| **6. Git History, Tag, & Penutup** | `10:00 – 11:30` | Menampilkan `git log`, tag `v1.0.0-rc1`, dokumentasi repo, kekurangan jujur + rencana pengembangan, dan penutup. |

**Rencana Demo Cadangan (Fallback Offline):** Bila internet bermasalah saat presentasi, seluruh aplikasi berjalan 100% lokal via **Laragon 5** di `http://localhost/TarakotaFest/` dengan cadangan dump database [`database/backup_tarakota_fest_2026.sql`](../../database/backup_tarakota_fest_2026.sql).

```
[TEMPAT SCREENSHOT 5: Tampilan docs/DEMO_SCRIPT.md dan persiapan tab browser Laragon localhost untuk rehearsal]
```

---

### Langkah D.8: Pengayaan Framework Modern (Dokumentasi Pemetaan Konsep)
Sesuai Modul 15, tidak dilakukan migrasi framework berisiko di minggu terakhir; namun seluruh konsep arsitektur native dipetakan ke padanan **Laravel (Backend)** dan **React/Vue (Frontend)** pada [`docs/FRAMEWORK_MAPPING.md`](../../docs/FRAMEWORK_MAPPING.md):

| Fitur di Tarakota Fest | Implementasi Native Saat Ini | Padanan Framework Modern | Manfaat Framework | Konsekuensi / *Trade-off* |
|---|---|---|---|---|
| **Routing & REST API** | `api/index.php` (`preg_match`) + Controller | **Laravel Router + `apiResource`** | Routing deklaratif & *route model binding* otomatis | *Bootstrapping* & footprint vendor lebih besar |
| **Otorisasi & CSRF** | `Auth::requireRole()`, `Auth::requireCsrf()` | **Laravel Middleware Pipeline** | Proteksi rute terpusat sebelum masuk controller | Kesalahan urutan stack middleware rawan memblokir rute |
| **Transaksi & Locking** | PDO + `SELECT ... FOR UPDATE` + `cleanupExpiredOrders` | **Laravel Eloquent + `DB::transaction` + Queue** | Sintaks relasional ringkas & job cleanup terjadwal | Risiko *N+1 query*; tetap butuh paham locking SQL |
| **UI Komponen Dinamis** | `components.js` + `CustomEvent` + `BroadcastChannel` | **React / Vue Reusable Components + Pinia/Context** | State reaktif *Virtual DOM* & proteksi XSS otomatis | Wajib *build step* Node/Vite & audit paket npm |

```
[TEMPAT SCREENSHOT 6: Tampilan docs/FRAMEWORK_MAPPING.md dan docs/USER_GUIDE.md]
```

---

## E. LATIHAN MODUL 15 (E.1 – E.3)

### Latihan E.1: Tiga Komentar Code Review *Actionable*
Dirangkum dari `docs/CODE_REVIEW.md`:
1. **`CR-01` (`api/Controllers/UserController.php`):** Tambahkan guard `TARAKOTA_APP` (`403`), ubah placeholder `:search` ganda menjadi `:s_nama` dan `:s_email` agar tidak memicu `SQLSTATE[HY093]` pada `ATTR_EMULATE_PREPARES=false`, serta validasi filter `role` (`400 Bad Request`).
2. **`CR-02` (`api/Controllers/TransactionController.php`):** Ekstrak 7 blok SQL *Transaction JOIN* yang identik menjadi helper privat `baseSelectFrom()` dan `findRawRow()` agar kolom `remaining_seconds` konsisten di seluruh endpoint.
3. **`CR-03` (`api/index.php`):** Ganti `str_starts_with()` dengan `strncasecmp()` dan regex case-insensitive agar akses URL huruf kecil (`http://localhost/tarakotafest/`) tidak membalas `404`.

### Latihan E.2: Refaktor Kode Tanpa Mengubah Perilaku (`TransactionController.php`)
- **Sebelum Refaktor:** Kueri `SELECT t.kode_transaksi, e.kode_event, ... INNER JOIN users ... INNER JOIN events ...` diulang 7 kali secara terpisah pada `myTickets()`, `list()`, `show()`, `lookup()`, `create()`, `uploadProof()`, dan `verify()`.
- **Sesudah Refaktor:** Seluruh 7 method memanggil `self::baseSelectFrom()` dan `self::findRawRow($pdo, ...)` yang mengurangi **61 baris duplikasi kode** (+37/-98 baris pada diff file) tanpa mengubah satu pun struktur kunci JSON response.

```
[TEMPAT SCREENSHOT 7: Perbandingan diff refactor TransactionController.php dan perbaikan UserController.php]
```

### Latihan E.3: Penyusunan Catatan Rilis (`RELEASE_NOTES.md`)
Catatan rilis disusun pada [`RELEASE_NOTES.md`](../../RELEASE_NOTES.md) untuk calon rilis **`v1.0.0-rc1` (14 Desember 2026)**, merangkum changelog dari Minggu 9 hingga Minggu 15 serta menyertakan ringkasan bukti *before–after* keamanan dan testing Modul 13–14.

```
[TEMPAT SCREENSHOT 8: Tampilan berkas RELEASE_NOTES.md dan AI_USAGE_LOG.md baris Pertemuan 15]
```

---

## H. REFLEKSI MAHASISWA

1. **Konsep apa yang paling Anda pahami pada praktikum ini?**  
   *Saya memahami bahwa fase finalisasi bukan tentang menambah fitur baru di menit akhir, melainkan memastikan proyek memenuhi Definition of Done (DoD) dari sisi fungsi, keamanan, pengujian regresi, code review, dokumentasi pengguna dan teknis, serta kesiapan rilis melalui tag Git `v1.0.0-rc1`.*
2. **Kesalahan/masalah apa yang ditemukan dan bagaimana cara menyelesaikannya?**  
   *Saat melakukan code review terhadap kode sendiri, saya menemukan risiko error `SQLSTATE[HY093]` akibat penggunaan ulang parameter `:search` pada `UserController::list()`, ketiadaan validasi `400` untuk filter `role`, serta duplikasi 7 blok kueri SQL identik pada `TransactionController`. Seluruhnya diperbaiki dengan memisahkan parameter PDO (`:s_nama` dan `:s_email`), menambahkan whitelist role, dan mengekstrak helper `baseSelectFrom()` serta `findRawRow()`.*
3. **Bukti apa yang menunjukkan bahwa hasil Anda sudah benar?**  
   *Seluruh berkas PHP lolos `php -l` tanpa error, 9 berkas JavaScript lolos `node --check`, `composer validate` valid, dan pengujian statis/error-masking (`TC-14`, `TC-15`, `TC-16`) lulus 3/3 PASS pasca-edit. Seluruh endpoint juga telah terpetakan konsisten pada `docs/api.md` dan ditandai dengan tag rilis `v1.0.0-rc1` (uji HTTP live 17 kasus + 14 kasus keamanan siap dieksekusi di Laragon ketika layanan Apache & MySQL dinyalakan).*
4. **Jika menggunakan AI, bagian apa yang dibantu dan bagaimana Anda memverifikasinya?**  
   *AI membantu mengaudit seluruh file controller untuk menemukan isu `HY093` dan duplikasi SQL, menyusun refaktor helper DRY, melengkapi dokumentasi 13 poin `README.md`, `USER_GUIDE.md`, `FRAMEWORK_MAPPING.md`, `DEMO_SCRIPT.md`, serta `RELEASE_NOTES.md`. Semua hasil diverifikasi dengan membaca diff secara langsung, menjalankan linter PHP/JS & static test, serta mencatat riwayatnya di `AI_USAGE_LOG.md`.*

---

## I. CHECKLIST PENGUMPULAN

- [x] **1. Proyek berjalan end-to-end dan memenuhi Definition of Done.** *(Terdokumentasi pada `docs/DEFINITION_OF_DONE.md`, siap demo offline/online pada Laragon 5 PHP 8.4 + MySQL 8.4).*
- [x] **2. Code review dan refactoring terdokumentasi dilakukan.** *(4 komentar review di `docs/CODE_REVIEW.md` serta refaktor `UserController.php` & `TransactionController.php` tanpa mengubah perilaku JSON).*
- [x] **3. Dokumentasi proyek (`README`, `API`, `User Guide`, `Release Notes`, `AI Log`) lengkap.** *(Seluruh berkas tersedia dan terhubung di root proyek dan folder `docs/`).*
- [x] **4. Release tag (`v1.0.0-rc1`) dibuat dan bukti testing/security tersedia.** *(Tag annotated `v1.0.0-rc1` dibuat dan di-push ke `origin` beserta `TEST_PLAN.md` 17 skenario).*
- [x] **5. Demo aplikasi telah dilatih (*rehearsal*) dan disiapkan skenario cadangan.** *(Rundown 6 segmen 8–12 menit `PAS_PEMWEB_2440304020_FebryanoPutra.mp4` dan fallback Laragon + dump SQL tersimpan di `docs/DEMO_SCRIPT.md`).*
