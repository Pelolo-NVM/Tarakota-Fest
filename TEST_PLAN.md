# TEST PLAN & REGRESSION MATRIX — TARAKOTA FEST 2026

**Proyek:** Tarakota Fest 2026 (Platform Manajemen Konser Pesisir & E-Ticket Wallet)  
**Lingkungan Baseline Lokal:** Laragon 5 (Apache/2.4.68 + PHP 8.4.25 + MySQL 8.4) — `http://localhost/TarakotaFest/`  
**Automated Runner:** [`tests/functional_regression_test.php`](tests/functional_regression_test.php) & [`tests/security_audit_test.php`](tests/security_audit_test.php)

---

## 1. Cakupan Pengujian Berbasis Risiko
Test plan disusun melacak kebutuhan fungsional dan risiko utama aplikasi:
1. **Authentication & Portal Gate** (*happy path*, *wrong credentials*, *unauthenticated session*, *role separation*).
2. **Role-Based Access Control (RBAC)** (*privilege escalation prevention* & *CSRF verification*).
3. **CRUD & Database Integrity** (*Events lifecycle*, *PDO validation*, *400/404/422 consistency*, *empty state*, *user search HY093 fix*).
4. **Two-Step Ticketing & Concurrency Hold** (*15-minute hold timer*, *WITA timezone sync*, *E-Ticket Wallet `/api/my-tickets`*).
5. **Negative Validation & Production Error Masking** (*excess ticket qty*, *invalid demo URL*, `display_errors=Off`).
6. **Accessibility, Performance, SEO & 320px Responsive Flow**.

---

## 2. Daftar Test Case (17 Skenario Utama)

| ID | Kategori / Risiko | Skenario Uji | Expected Result | Actual Result (Laragon 5 Baseline) | Status |
|---|---|---|---|---|---|
| **TC-01** | Auth / Happy Path | Login admin valid ke `POST /api/admin/login` (`admin@tarakota.id`) | HTTP `200 OK`, role `admin`, `csrfToken` 64-char terbit, akses dashboard terbuka | HTTP `200`, `role=admin`, token CSRF aktif | **PASS** |
| **TC-02** | Auth / Invalid Input | Login dengan password salah pada `POST /api/login` | HTTP `401 Unauthorized`, pesan generik tanpa membocorkan eksistensi user | HTTP `401`, msg `"Email atau kata sandi salah."` | **PASS** |
| **TC-03** | Auth / Portal Gate | Akun `user` (`raka.pratama@example.com`) mengakses `POST /api/admin/login` & `GET /api/admin/session` | Ditolak HTTP `403 Forbidden`, wajib melalui login admin khusus | `POST /admin/login=403`, `GET /admin/session=403` | **PASS** |
| **TC-04** | RBAC / Unauthorized | Akun `user` (Viewer) mencoba `DELETE /api/events/EVT-01` secara manual | HTTP `403 Forbidden` (Akses ditolak) | HTTP `403` (`Role user tidak memiliki izin`) | **PASS** |
| **TC-05** | Auth / Unauthenticated | Akses `GET /api/me` tanpa cookie sesi aktif | HTTP `401 Unauthorized` | HTTP `401` | **PASS** |
| **TC-06** | CRUD Lifecycle | Admin membuat event (`POST 201`), update harga (`PATCH 200`), soft-delete (`DELETE 200`), cek publik (`GET 404`) | Semua transisi sukses konsisten, soft-delete menyembunyikan event dari publik | `Create=201 (EVT-11)`, `PATCH=200`, `DELETE=200`, `PublicCheck=404` | **PASS** |
| **TC-07** | Validation / Invalid Input | Admin mengirim `POST /api/events` dengan `title` kosong dan `price: -5000` | HTTP `422 Unprocessable Entity` + objek `errors` per kolom | HTTP `422`, `fields=title,category,dateLabel,price,totalQuota` | **PASS** |
| **TC-08** | API Boundary | Request `GET /api/events?page=0` dengan parameter paginasi tidak valid | HTTP `400 Bad Request` | HTTP `400` | **PASS** |
| **TC-09** | API Boundary | Request `GET /api/events/EVT-999` untuk ID tidak ada | HTTP `404 Not Found` | HTTP `404` | **PASS** |
| **TC-10** | Empty State | Pencarian `GET /api/events?search=ZZZZNONEXISTENT999` | HTTP `200 OK`, `items: []` kosong terstruktur tanpa error UI | HTTP `200`, `items=0` | **PASS** |
| **TC-11** | Core Business Flow | Checkout `POST /api/transactions`, hold 15 menit real-time (`+08:00`), lalu sinkronisasi ke `GET /api/my-tickets` | Order `201`, sisa detik ~`900`, tampil otomatis pada `data.items` di **Tiket Saya** | `Order=201`, `Wallet=200`, `FoundActiveHold=YES` (`remainingSeconds=900`) | **PASS** |
| **TC-12** | Negative Test 1 (E.1) | Pemesanan jumlah tiket melebihi batas (`qty: 999`) ke `POST /api/transactions` | HTTP `422 Unprocessable Entity` + pesan batas 1–10 tiket, kuota DB aman | HTTP `422` (`Jumlah tiket harus antara 1 hingga 10 per transaksi.`) | **PASS** |
| **TC-13** | Negative Test 2 (E.1) | Pendaftaran audisi band (`POST /api/bands`) dengan `demoUrl` bukan URL `https://` | HTTP `422 Unprocessable Entity` + error validasi kolom `demoUrl` | HTTP `422` (`Link demo lagu harus berupa URL valid...`) | **PASS** |
| **TC-14** | Production Error (E.3) | Simulasi kegagalan koneksi DB dengan `display_errors=Off` | HTTP `500 JSON` generik; tidak ada DSN, password, SQLSTATE, atau stack trace bocor | `api-display-errors-0=YES`, `htaccess-Off=YES`, `clean-generic-500=YES` | **PASS** |
| **TC-15** | Accessibility & SEO | Audit seluruh 9 halaman HTML (`lang="id"`, `<meta name="description">`, `script[defer]`) | Seluruh halaman valid metadata SEO & non-blocking script | `lang="id"=OK`, `meta[description]=OK`, `script[defer]=OK` | **PASS** |
| **TC-16** | Responsive 320px & Perf | Audit grid layout pada viewport `320px`, `background-attachment`, dan `content-visibility` | Nol horizontal overflow pada `320px`, tidak ada scroll jank | `320px-safe-grid=OK`, `no-fixed-bg-jank=OK`, `content-visibility=OK` | **PASS** |
| **TC-17** | Admin User Search (CR-01) | Pencarian admin `GET /api/users?search=raka&role=user` & role invalid (`?role=superhacker`) | `200 OK` tanpa error PDO `HY093`; role tidak valid membalas `400 Bad Request` | `Search=200`, `InvalidRole=400` | **PASS** |

---

## 3. Cara Menjalankan Ulang Pengujian (Regression Check)
```bash
# 1. Functional & Regression Suite (16 Test Cases)
php tests/functional_regression_test.php

# 2. Security & OWASP Audit Suite (14 Test Cases)
php tests/security_audit_test.php

# 3. Static & CI Mode (tanpa server HTTP lokal)
php tests/functional_regression_test.php --static-only
```
