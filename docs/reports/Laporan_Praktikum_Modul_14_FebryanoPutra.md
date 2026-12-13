# LAPORAN PRAKTIKUM PEMROGRAMAN WEB
## MODUL 14: TESTING, ACCESSIBILITY/PERFORMANCE AUDIT, DEPLOYMENT, DAN PENGANTAR CI/CD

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

### Langkah D.1 & D.2: Penyusunan `TEST_PLAN.md` dan 16 Test Case
Berdasarkan analisis risiko sistem **Tarakota Fest 2026** (autentikasi, RBAC portal admin, manajemen event CRUD, reservasi tiket hold 15 menit & E-Ticket Wallet, validasi input, penanganan error API, serta tata letak 320px), disusun berkas [`TEST_PLAN.md`](TEST_PLAN.md) di root proyek yang memuat **16 skenario uji terstruktur** (*happy path*, *invalid input*, *unauthorized access*, *empty state*, *production error simulation*, *negative tests*, dan *responsive/accessibility audit*).

| ID | Kategori / Risiko | Skenario Uji | Expected Result | Actual Result (Laragon 5 Baseline) | Status |
|---|---|---|---|---|---|
| **TC-01** | Auth / Happy Path | Login admin valid ke `POST /api/admin/login` (`admin@tarakota.id`) | HTTP `200 OK`, role `admin`, `csrfToken` 64-char terbit | HTTP `200`, `role=admin`, token CSRF aktif | **PASS** |
| **TC-02** | Auth / Invalid Input | Login dengan password salah pada `POST /api/login` | HTTP `401 Unauthorized`, pesan error generik | HTTP `401`, msg `"Email atau kata sandi salah."` | **PASS** |
| **TC-03** | Auth / Portal Gate | Akun `user` (`raka.pratama@example.com`) mengakses `/admin/login` & `/admin/session` | Ditolak HTTP `403 Forbidden` | `POST /admin/login=403`, `GET /admin/session=403` | **PASS** |
| **TC-04** | RBAC / Unauthorized | Akun `user` (Viewer) mencoba `DELETE /api/events/EVT-01` manual | HTTP `403 Forbidden` | HTTP `403` (`Role user tidak memiliki izin`) | **PASS** |
| **TC-05** | Auth / Unauthenticated | Akses `GET /api/me` tanpa sesi login aktif | HTTP `401 Unauthorized` | HTTP `401` | **PASS** |
| **TC-06** | CRUD Lifecycle | Create event (`201`), PATCH harga (`200`), Soft Delete (`200`), Cek publik (`404`) | Semua transisi sukses konsisten, soft-delete menyembunyikan item | `Create=201 (EVT-11)`, `PATCH=200`, `DELETE=200`, `PublicCheck=404` | **PASS** |
| **TC-07** | Validation | Kirim `POST /api/events` dengan kolom kosong dan `price: -5000` | HTTP `422 Unprocessable Entity` + objek `errors` | HTTP `422`, `fields=title,category,dateLabel,price,totalQuota` | **PASS** |
| **TC-08** | API Boundary | Request `GET /api/events?page=0` | HTTP `400 Bad Request` | HTTP `400` | **PASS** |
| **TC-09** | API Boundary | Request `GET /api/events/EVT-999` | HTTP `404 Not Found` | HTTP `404` | **PASS** |
| **TC-10** | Empty State | Pencarian `GET /api/events?search=ZZZZNONEXISTENT999` | HTTP `200 OK`, `items: []` kosong | HTTP `200`, `items=0` | **PASS** |
| **TC-11** | Ticketing & Hold 15m | Checkout `POST /api/transactions`, cek sinkronisasi di `GET /api/my-tickets` | Order `201`, sisa detik ~`900`, tampil di `data.items` | `Order=201`, `Wallet=200`, `FoundActiveHold=YES` (`900s`) | **PASS** |
| **TC-12** | Negative Test 1 (E.1) | Pemesanan melebihi batas (`qty: 999`) ke `POST /api/transactions` | HTTP `422` + error kolom `qty` | HTTP `422` (`Jumlah tiket harus antara 1 hingga 10 per transaksi.`) | **PASS** |
| **TC-13** | Negative Test 2 (E.1) | Daftar band dengan `demoUrl` tidak valid (bukan `https://`) | HTTP `422` + error kolom `demoUrl` | HTTP `422` (`Link demo lagu harus berupa URL valid...`) | **PASS** |
| **TC-14** | Prod Error Mask (E.3) | Simulasi kegagalan koneksi DB pada `display_errors=Off` | HTTP `500 JSON` generik tanpa stack trace / password | `api-display-errors-0=YES`, `htaccess-Off=YES`, `clean-generic-500=YES` | **PASS** |
| **TC-15** | Accessibility & SEO | Cek seluruh 9 halaman HTML (`lang="id"`, `meta[description]`, `script[defer]`) | Seluruh halaman memenuhi standar HTML & defer script | `lang="id"=OK`, `meta[description]=OK`, `script[defer]=OK` | **PASS** |
| **TC-16** | Responsive 320px & Perf | Cek CSS grid anti-overflow `320px`, `background-attachment`, `content-visibility` | Tidak ada horizontal scroll `320px`, render ringan | `320px-safe-grid=OK`, `no-fixed-bg-jank=OK`, `content-visibility=OK` | **PASS** |

```
[TEMPAT SCREENSHOT 1: Tampilan dokumen TEST_PLAN.md dan hasil eksekusi php tests/functional_regression_test.php]
```

---

### Langkah D.3: Eksekusi Baseline Test di Laragon 5 Localhost
Pengujian otomatis fungsional, validasi, otorisasi, alur pemesanan 15 menit, dan regresi keamanan dijalankan langsung pada server **Laragon 5** (`Apache/2.4.68`, `PHP 8.4.25`, `MySQL 8.4`) melalui alamat `http://localhost/TarakotaFest/api`.

```text
====================================================================
TARAKOTA FEST 2026 - MODUL 14 FUNCTIONAL & REGRESSION TEST SUITE
Target: http://localhost/TarakotaFest/api
====================================================================

[PASS] [TC-15] Accessibility & SEO HTML Baseline (lang, meta description, defer scripts) -> lang="id"=OK, meta[description]=OK, script[defer]=OK
[PASS] [TC-16] Responsive 320px & CSS Rendering Optimization Check -> 320px-safe-grid=OK, no-fixed-bg-jank=OK, content-visibility=OK
[PASS] [TC-14] Production display_errors=Off & DB Error Masking (Latihan E.3) -> api-display-errors-0=YES, htaccess-Off=YES, clean-generic-500=YES
[PASS] [TC-01] Admin Login Valid -> 200 OK & Session Role Admin -> HTTP 200, role=admin
[PASS] [TC-02] Invalid Password -> 401 Generic Error Message -> HTTP 401, msg="Email atau kata sandi salah."
[PASS] [TC-03] Non-Admin User Blocked from Admin Portal Gate (403) -> POST /admin/login=403, GET /admin/session=403
[PASS] [TC-04] Viewer Attempting DELETE /events/EVT-01 -> 403 Forbidden -> HTTP 403
[PASS] [TC-05] Unauthenticated GET /api/me -> 401 Unauthorized -> HTTP 401
[PASS] [TC-06] CRUD Events Lifecycle -> Create=201 (EVT-11), PATCH=200, DELETE=200, PublicCheck=404
[PASS] [TC-07] Invalid Event Payload -> 422 With Field Errors -> HTTP 422, fields=title,category,dateLabel,price,totalQuota
[PASS] [TC-08] Invalid Query Parameter (?page=0) -> 400 Bad Request -> HTTP 400
[PASS] [TC-09] Non-Existent Resource (/events/EVT-999) -> 404 Not Found -> HTTP 404
[PASS] [TC-10] Empty Search State -> 200 OK With Empty Items Array -> HTTP 200, items=0
[PASS] [TC-11] Two-Step 15-Min Hold & E-Ticket Wallet (/my-tickets) Sync -> Order=201, Wallet=200, FoundActiveHold=YES
[PASS] [TC-12] Negative Test 1: Excess Ticket Quantity (999) Rejected (422)
[PASS] [TC-13] Negative Test 2: Band Registration Invalid Demo URL Rejected (422)

====================================================================
REGRESSION SUMMARY: 16/16 TEST CASES PASSED
====================================================================
```

```
[TEMPAT SCREENSHOT 2: Terminal output eksekusi php tests/functional_regression_test.php (16/16 PASS) dan security_audit_test.php (14/14 PASS)]
```

---

### Langkah D.4 & D.5: Audit Accessibility, Performance, SEO & Perbaikan Kualitas (5 Temuan)
Audit kode sumber dan perilaku peramban dilakukan pada halaman utama (`index.html`), pemesanan (`pemesanan.html`), dompet tiket (`tiket-saya.html`), serta stylesheet (`base.css`, `public.css`). Ditemukan **5 isu kualitas nyata** dan seluruhnya diperbaiki:

1. **Perbaikan 1 — Reflow 320px / Horizontal Overflow (Accessibility WCAG 1.4.10):**
   - *Sebelum:* Kelas `.ticket-grid` (`minmax(300px, 1fr)`) dan `.eticket-wallet-grid` (`minmax(320px, 1fr)`) memaksa kolom selebar `300px–320px` di dalam kontainer `288px` pada layar ponsel `320px`, menyebabkan *horizontal scrollbar*.
   - *Sesudah:* Diperbaiki menjadi `minmax(min(100%, 280px), 1fr)` di `assets/css/public.css` sehingga tata letak menyesuaikan penuh tanpa overflow di layar `320px`.
2. **Perbaikan 2 — Asosiasi Error Formulir & Modal Inertness (Accessibility WCAG 1.3.1 & 2.4.3):**
   - *Sebelum:* Fungsi `applyFieldErrors()` di `assets/js/components.js` hanya memberi `aria-invalid="true"` tanpa menghubungkan `aria-describedby` ke elemen pesan kesalahan; serta saat modal terbuka, konten latar (`<header>`, `<main>`, `<footer>`) belum diset `inert`.
   - *Sesudah:* Menambahkan penetapan `id` + `role="status"` + `aria-describedby` otomatis pada setiap error input, menonaktifkan latar belakang modal dengan `inert`, dan membungkus tautan footer ke dalam `<nav aria-label="Navigasi Footer">`.
3. **Perbaikan 3 — Render-Blocking Script, Prioritas LCP, Lazy Loading, & Paint Optimization (Performance):**
   - *Sebelum:* Tag `<script src="...">` belum menggunakan `defer`; logo hero LCP belum memiliki `fetchpriority="high"`; gambar galeri polaroid dan kartu tiket di bawah viewport belum memakai `loading="lazy" decoding="async"`; `body` memakai `background-attachment: fixed` yang memicu *repaint* saat scroll; serta `.section-block` belum memanfaatkan `content-visibility: auto`.
   - *Sesudah:* Seluruh skrip eksternal pada 9 berkas HTML diberi atribut `defer`, logo hero diberi `fetchpriority="high" decoding="sync"`, gambar bawah viewport diberi `loading="lazy" decoding="async"`, `background-attachment: fixed` dihapus, dan `content-visibility: auto` diterapkan.
4. **Perbaikan 4 — Kelengkapan Metadata Deskripsi SEO (Lighthouse SEO Audit):**
   - *Sebelum:* Seluruh halaman publik maupun admin belum memiliki tag `<meta name="description">`.
   - *Sesudah:* Menambahkan `<meta name="description">` unik yang deskriptif di seluruh 9 berkas HTML (`index.html`, `jadwal.html`, `pemesanan.html`, `tiket-saya.html`, `daftar-band.html`, `login.html`, `register.html`, `admin/login.html`, `admin/dashboard.html`).
5. **Perbaikan 5 — Kompresi HTTP & Cache Policy Server (Performance & Production Hardening):**
   - *Sebelum:* Berkas `.htaccess` root belum mengatur kompresi teks `mod_deflate` maupun header caching `mod_expires`.
   - *Sesudah:* Menambahkan konfigurasi `mod_deflate` untuk HTML/CSS/JS/JSON/SVG serta `mod_expires` (7 hari untuk CSS/JS terversi, 30 hari untuk gambar/SVG, dan `no-cache, must-revalidate` untuk dokumen `.html`).

```
[TEMPAT SCREENSHOT 3: Lighthouse / Browser DevTools Audit & tampilan responsif 320px tanpa horizontal scroll]
```

---

### Langkah D.6 & D.7: Deployment, Backup Database, dan Konfigurasi Production
Sesuai standar deployment aman pada panduan [`DEPLOYMENT.md`](DEPLOYMENT.md):
1. **Backup Database Lokal Sebelum Deployment:**
   Diekspor menggunakan utilitas `mysqldump` MySQL 8.4 ke berkas lokal terproteksi:
   ```bash
   mysqldump -h 127.0.0.1 -u root tarakota_fest_2026 > database/backup_tarakota_fest_2026.sql
   ```
   *(Ukuran berkas: `13.354 bytes`, dikecualikan dari Git melalui `.gitignore` dan diblokir akses HTTP-nya oleh `.htaccess`).*
2. **Pemisahan Secret & Error Masking Production:**
   - Pada `api/index.php`: `ini_set('display_errors', '0');` mencegah output error PHP.
   - Pada `.htaccess`: `php_flag display_errors Off`, `Options -Indexes`, serta blokir `403 Forbidden` terhadap `/config/`, `/database/`, `/tests/`, `/.github/`, `.env`, `.sql`, dan `.md`.
   - Verifikasi live via HTTP ke server lokal memastikan:
     - `http://localhost/TarakotaFest/config/database.php` -> **HTTP 403**
     - `http://localhost/TarakotaFest/database/backup_tarakota_fest_2026.sql` -> **HTTP 403**
     - `http://localhost/TarakotaFest/TEST_PLAN.md` -> **HTTP 403**
     - `http://localhost/TarakotaFest/api/health` -> **HTTP 200** (`{"status":"healthy"}`)

```
[TEMPAT SCREENSHOT 4: Output terminal pengujian akses HTTP 403 ke config/database.php & backup SQL serta 200 OK ke api/health]
```

---

### Langkah D.8: Pipeline Continuous Integration (`.github/workflows/ci.yml`)
Ditambahkan alur kerja otomatis GitHub Actions pada [`.github/workflows/ci.yml`](.github/workflows/ci.yml) untuk memvalidasi setiap *push* dan *pull request* secara otomatis menggunakan **PHP 8.4** dan **Node.js 20**:
- **PHP Syntax Check (`php -l`):** Memindai seluruh file `.php` di repository.
- **Composer Validation:** Memvalidasi manifes dependensi `composer.json`.
- **JavaScript Syntax Check (`node --check`):** Memvalidasi seluruh skrip client di `assets/js/`.
- **Static Quality & Production Error Check:** Mengeksekusi `php tests/functional_regression_test.php --static-only`.

```
[TEMPAT SCREENSHOT 5: Isi file .github/workflows/ci.yml atau status GitHub Actions workflow]
```

---

## E. JAWABAN LATIHAN (E.1 – E.3)

### Latihan E.1: Penambahan Dua Negative Test Baru
Ditambahkan dua skenario uji negatif baru yang sebelumnya belum tercakup, baik di dokumen [`TEST_PLAN.md`](TEST_PLAN.md) maupun pada skrip otomatis [`tests/functional_regression_test.php`](tests/functional_regression_test.php):
1. **Negative Test 1 (`TC-12`) — Pembelian Kuantitas Tiket Ekstrem (`qty = 999`):**
   - Mengirimkan `POST /api/transactions` dengan `qty: 999`.
   - **Hasil:** Server menolak transaksi dengan status **HTTP 422 Unprocessable Entity** (`Jumlah tiket harus antara 1 hingga 10 per transaksi.`) sebelum menyentuh penguncian kuota basis data.
2. **Negative Test 2 (`TC-13`) — Pendaftaran Audisi Band Tanpa URL Demo Valid:**
   - Mengirimkan `POST /api/bands` dengan `demoUrl: "not-a-valid-https-link"`.
   - **Hasil:** Server menolak pendaftaran dengan status **HTTP 422 Unprocessable Entity** (`Link demo lagu harus berupa URL valid berawalan https:// atau http://.`), mencegah data tautan palsu masuk ke antrean kurator.

### Latihan E.2: Dampak Perbaikan Satu Temuan Audit Terhadap Pengguna
Dipilih temuan **Reflow Tata Letak `320px` & Asosiasi Error Formulir (`aria-describedby`)**:
- **Dampak bagi Pengguna Seluler Layar Kecil:** Sebelumnya grid katalog dan dompet tiket memakai lebar minimum keras `300px–320px`, sehingga di ponsel kecil (lebar `320px`, ruang konten `288px`) kartu terpotong di tepi kanan dan pengguna harus menggeser layar secara horizontal saat membaca harga dan menekan tombol **"Pilih Event"** atau **"Unggah Bukti Bayar"**. Setelah diperbaiki dengan `minmax(min(100%, 280px), 1fr)`, seluruh kartu tampil proporsional dalam satu kolom utuh tanpa *horizontal scroll*.
- **Dampak bagi Pengguna Pembaca Layar (*Screen Reader*):** Penambahan `aria-describedby` pada `applyFieldErrors()` membuat penyandang tunanetra yang memfokuskan input salah langsung mendengar alasan kesalahan spesifik (misal *"Nomor WhatsApp harus 9 hingga 18 digit angka"*) tanpa harus mencari teks error secara manual di halaman.

### Latihan E.3: Simulasi Setting Production `display_errors=Off`
Simulasi dijalankan langsung melalui CLI PHP 8.4 dengan flag `-d display_errors=Off` dan percobaan koneksi PDO ke database yang sengaja disalahkan (`non_existent_tarakota_db` dengan kredensial tiruan `secret_pass_123`):
- **Output ke Client:**
  ```json
  {"ok":false,"status":500,"message":"Terjadi kesalahan pada database MySQL."}
  ```
- **Analisis:** Tidak ada satu pun informasi sensitif (*DSN*, *username/password*, `SQLSTATE`, maupun jalur file server) yang muncul ke klien karena pesan asli hanya dicatat di log internal server via `error_log()`, sementara konfigurasi `.htaccess` dan `api/index.php` memastikan `display_errors` selalu mati.

```
[TEMPAT SCREENSHOT 6: Hasil simulasi display_errors=Off pada TC-14 menampilkan HTTP 500 JSON generik tanpa stack trace]
```

---

## H. REFLEKSI MAHASISWA

1. **Konsep apa yang paling Anda pahami pada praktikum ini?**  
   *Saya memahami bahwa pengujian perangkat lunak harus berbasis risiko (mencakup happy path, negative test, otorisasi, empty state, dan error handling) serta bahwa audit kualitas seperti aksesibilitas dan performa berdampak langsung pada pengalaman pengguna nyata, bukan sekadar mengejar angka skor. Saya juga memahami pentingnya memisahkan konfigurasi development dan production (`display_errors=Off`, secret `.env`, backup database, dan regression test pasca-deploy).*

2. **Kesalahan/masalah apa yang ditemukan dan bagaimana cara menyelesaikannya?**  
   *Masalah utama yang ditemukan adalah selisih lebar grid CSS (`300px–320px`) pada viewport `320px` yang menyebabkan overflow horizontal, belum terhubungnya `aria-describedby` pada error formulir, ketiadaan tag `<meta name="description">` dan atribut `defer` pada script, serta hilangnya kompresi `mod_deflate` di `.htaccess`. Seluruhnya diselesaikan dengan refactoring CSS responsif modern (`min(100%, 280px)`), pembaruan helper validasi DOM & `inert` modal di `components.js`, optimasi atribut HTML5, serta hardening `.htaccess`.*

3. **Bukti apa yang menunjukkan bahwa hasil Anda sudah benar?**  
   *Seluruh pemeriksaan sintaks (`php -l` pada 17 file PHP, `node --check` pada seluruh file JS, dan `composer validate`) lulus tanpa error. Eksekusi `php tests/functional_regression_test.php` lulus **16/16 test case (100% PASS)** dan `php tests/security_audit_test.php` lulus **14/14 test case (100% PASS)**, ditambah verifikasi langsung bahwa berkas sensitif mengembalikan HTTP `403 Forbidden` sedangkan `/api/health` mengembalikan HTTP `200 OK`.*

4. **Jika menggunakan AI, bagian apa yang dibantu dan bagaimana Anda memverifikasinya?**  
   *AI membantu merancang test case berbasis risiko pada `TEST_PLAN.md`, menyusun skrip regresi otomatis `tests/functional_regression_test.php`, mengidentifikasi perbaikan modern web guidance (LCP `fetchpriority`, `content-visibility`, `inert`, `aria-describedby`), serta menyusun template CI/CD `.github/workflows/ci.yml`. Seluruh keluaran diverifikasi secara langsung dengan menjalankan test suite di Laragon 5 PHP 8.4 CLI, memeriksa diff kode, dan mencatatnya ke `AI_USAGE_LOG.md`.*

---

## I. CHECKLIST PENGUMPULAN

- [x] **1. Test plan dan hasil testing tersedia.** *(Tersimpan di `TEST_PLAN.md` dan `tests/functional_regression_test.php` dengan hasil 16/16 PASS).*
- [x] **2. Accessibility/performance audit dilakukan dan temuan prioritas diperbaiki.** *(5 temuan kualitas pada HTML, CSS, JS, dan `.htaccess` telah diaudit dan diperbaiki).*
- [x] **3. Regression check dilakukan setelah perbaikan/deployment.** *(16/16 functional regression + 14/14 security audit lulus 100% pasca perbaikan).*
- [x] **4. URL staging/production dapat diakses saat penilaian.** *(Terverifikasi stabil di lingkungan Laragon lokal `http://localhost/TarakotaFest/` serta dilengkapi panduan `DEPLOYMENT.md` untuk deployment hosting/tunnel saat demo).*
- [x] **5. Catatan deployment dan bukti before-after disimpan di repository.** *(Terdokumentasi lengkap pada `DEPLOYMENT.md`, `.github/workflows/ci.yml`, `TEST_PLAN.md`, `AI_USAGE_LOG.md`, dan laporan OBE).*
