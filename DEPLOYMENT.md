# PANDUAN DEPLOYMENT & CHECKLIST STAGING/PRODUCTION — TARAKOTA FEST 2026

Dokumen ini merupakan panduan standar untuk melakukan *deployment* aplikasi **Tarakota Fest 2026** dari lingkungan pengembangan lokal (**Laragon 5**) menuju server **Staging / Production** sesuai standar **Modul 14 (OBE)**.

---

## 1. Pemisahan Konfigurasi Development vs Production

| Komponen | Development (Laragon 5 Lokal) | Staging / Production Server |
|---|---|---|
| **URL Akses** | `http://localhost/TarakotaFest/` | `https://<domain-anda>/` (atau VirtualHost / Tunnel HTTPS) |
| **`display_errors`** | `0` di `api/index.php` (log lokal via `error_log`) | **`Off` mutlak** di `php.ini` dan `.htaccess` (`php_flag display_errors Off`) |
| **Database Host / User** | `127.0.0.1`, user `root` tanpa password | Host DB terkelola, **user khusus dengan privilege minimum** (hanya `SELECT, INSERT, UPDATE, DELETE` pada `tarakota_fest_2026`), password kuat |
| **Kredensial `.env`** | File `.env` lokal (**di-ignore Git**) | Disuntikkan melalui `.env` server (`chmod 600`) atau panel Environment Variables hosting |
| **HTTPS / TLS** | HTTP lokal | **Wajib HTTPS** + aktifkan header `Strict-Transport-Security` |
| **Cookie Session** | `HttpOnly`, `SameSite=Lax` | Tambahkan `secure => true` saat domain menggunakan HTTPS penuh |

---

## 2. Backup Basis Data Sebelum Deployment
Sebelum perubahan besar atau migrasi ke server staging/production, cadangan basis data dibuat pada:
- File backup SQL: [`database/backup_tarakota_fest_2026.sql`](database/backup_tarakota_fest_2026.sql)
- Skema awal & seed: [`database/schema.sql`](database/schema.sql)

*(Catatan: Direktori `database/`, `config/`, `tests/`, `.github/`, serta seluruh berkas `.sql` dan `.env` diblokir akses langsungnya dari browser melalui aturan `RewriteRule` di [`.htaccess`](.htaccess)).*

---

## 3. Langkah Deployment ke Server Staging / Production (PHP 8.2+ / 8.4 + MySQL 8)

1. **Siapkan File Kode Bersih (Tanpa Secret):**
   - Pastikan berkas `.env` lokal tidak ikut ter-commit atau terunggah ke repository publik (`git status` bersih dari `.env`).
2. **Konfigurasi Database Production:**
   - Buat database MySQL baru (misal `tarakota_fest_prod`) dengan collation `utf8mb4_unicode_ci`.
   - Impor skema & data awal dari `database/schema.sql` atau `database/backup_tarakota_fest_2026.sql` melalui phpMyAdmin / MySQL CLI.
   - Buat file `.env` di root web server mengacu pada template [`.env.example`](.env.example):
     ```env
     TARAKOTA_DB_HOST=<host-mysql-production>
     TARAKOTA_DB_PORT=3306
     TARAKOTA_DB_NAME=<nama-db-production>
     TARAKOTA_DB_USER=<user-mysql-khusus>
     TARAKOTA_DB_PASS=<password-kuat>
     ```
3. **Verifikasi Hak Akses Direktori (`Permission`):**
   - Pastikan server web (Apache/Nginx/PHP-FPM) memiliki izin tulis (*write*) ke `uploads/posters/` dan `uploads/proofs/`, serta **tidak mengeksekusi script PHP** di dalam folder `uploads/`.
   - Berkas sensitif (`.env`, `config/database.php`) tidak dapat diakses langsung via HTTP (verifikasi `GET /config/database.php` mengembalikan HTTP `403 Forbidden`).
4. **Pastikan Setting Production Aktif:**
   - Cek [`api/index.php`](api/index.php) baris `ini_set('display_errors', '0');`.
   - Cek [`.htaccess`](.htaccess) mengandung `php_flag display_errors Off`, `Options -Indexes`, serta kompresi GZIP `mod_deflate` & cache header `mod_expires`.

---

## 4. Checklist Deployment & Verifikasi Pasca-Deploy (Regression Check)

- [x] **1. `.env` & Secret Terpisah:** Kredensial tidak tersimpan hardcoded di repository publik.
- [x] **2. Error Display Off:** Simulasi kegagalan DB hanya mengembalikan pesan JSON HTTP `500` generik tanpa stack trace.
- [x] **3. Directory Protection:** Akses HTTP langsung ke `/config/`, `/database/`, `/.env.example`, dan `/TEST_PLAN.md` mengembalikan `403 Forbidden`.
- [x] **4. Health Check API:** Endpoint `GET /api/health` merespons `200 OK` (`"status": "healthy"`).
- [x] **5. Regression Test Pasca-Deploy:** Jalankan `php tests/functional_regression_test.php <BASE_API_URL_TARGET>` dan `php tests/security_audit_test.php` setelah deploy untuk memastikan 0 fitur rusak.
