# DEFINITION OF DONE (DoD) & PEMERIKSAAN KESEHATAN PROYEK — TARAKOTA FEST 2026

**Versi Target:** `v1.0.0-rc1` (Release Candidate 1 — Pertemuan 15)  
**Penanggung Jawab:** Febryano Putra (NPM: `2440304020`)  
**Lingkungan Uji & Fallback:** Laragon 5 (`Apache 2.4.68` + `PHP 8.4.25` + `MySQL 8.4.3`) — `http://localhost/TarakotaFest/`

---

## 1. Checklist *Definition of Done (DoD)* Full-Stack

| Dimensi Kualitas | Kriteria Selesai (*Done Criteria*) | Bukti Terverifikasi | Status |
|---|---|---|---|
| **1. Fungsi Inti** | Seluruh alur publik (`Beranda`, `Jadwal`, `Pemesanan` hold 15 menit + 3-digit kode unik, `Tiket Saya` E-Pass QR & unggah bukti, `Daftar Band`) dan Portal Admin (`Login`, `Analitik`, `CRUD Event + Soft Delete`, `Verifikasi Transaksi`, `Kurasi Band -> Jadwal`, `Manajemen User RBAC`) berjalan konsisten baik alur normal maupun gagal. | `TEST_PLAN.md` (`TC-01` s.d. `TC-17`) & pengujian end-to-end | **LULUS** |
| **2. Keamanan** | Password hashing BCrypt, sesi cookie `HttpOnly` + `SameSite=Lax`, pemisahan gate admin (`/api/admin/login` & `/api/admin/session`), 100% PDO prepared statements (`EMULATE_PREPARES=false`), CSRF token `hash_equals()`, mitigasi IDOR `uploadProof`, 5 HTTP Security Headers, serta `.env` & backup SQL diisolasi oleh `.gitignore` dan `.htaccess`. | `tests/security_audit_test.php` (14/14 PASS) + Modul 13 Audit | **LULUS** |
| **3. Pengujian** | Tersedia minimal 12 skenario uji berbasis risiko (terpenuhi 17 functional test + 14 security test), mencakup negative tests, empty state, simulasi `display_errors=Off`, dan uji ulang (*regression*) setelah refactor/perbaikan. | `tests/functional_regression_test.php` & `TEST_PLAN.md` | **LULUS** |
| **4. Audit Kualitas (A11y/Perf/320px)** | Perbaikan layout overflow `320px`, `aria-describedby` + `role="status"` pada validasi error, `inert` modal dialog, `defer` script, `fetchpriority="high"` LCP, `loading="lazy"`, `<meta name="description">`, serta `mod_deflate`/`mod_expires` di `.htaccess`. | Audit & perapihan Modul 14 (`TC-15`, `TC-16` PASS) | **LULUS** |
| **5. Dokumentasi** | `README.md` (13 bagian minimum), `docs/api.md` sesuai endpoint aktual, `docs/USER_GUIDE.md`, `RELEASE_NOTES.md`, `DEPLOYMENT.md`, `TEST_PLAN.md`, `docs/CODE_REVIEW.md`, `docs/FRAMEWORK_MAPPING.md`, & `AI_USAGE_LOG.md` terisi mutakhir. | Seluruh berkas Markdown lengkap di root & `docs/` | **LULUS** |
| **6. Publikasi & Fallback** | Berkas siap dideploy ke staging/production tanpa secret di repo publik, dilengkapi backup lokal `database/backup_tarakota_fest_2026.sql`, fallback Laragon 5 + PHP 8.4 terdokumentasi, dan CI GitHub Actions PHP 8.4. | `DEPLOYMENT.md`, `.github/workflows/ci.yml`, `.htaccess` | **LULUS** |
| **7. Bukti Proses Individual** | Riwayat commit Git runtut per milestone, pull request & code review terdokumentasi, tag `v1.0.0-rc1` dibuat pada kondisi bersih dan lulus uji. | `git log --oneline`, tag `v1.0.0-rc1`, `AI_USAGE_LOG.md` | **LULUS** |

---

## 2. Pemeriksaan Kesehatan & Isu Prioritas Sebelum Finalisasi

| Prioritas | Masalah yang Terdeteksi Saat Audit Pra-Rilis | Lokasi | Keputusan & Tindakan | Status |
|---|---|---|---|---|
| **Tinggi (P1)** | Pencarian user di portal admin (`?search=...`) memicu risiko `SQLSTATE[HY093]` karena placeholder `:search` dipakai 2x saat `ATTR_EMULATE_PREPARES=false`, serta belum ada guard `TARAKOTA_APP` di `UserController`. | `api/Controllers/UserController.php` | Diperbaiki menjadi parameter unik `:s_nama` dan `:s_email`, ditambahkan guard `TARAKOTA_APP` & validasi role `400`, serta dikunci oleh `TC-17`. | **RESOLVED** |
| **Tinggi (P1)** | URL browser berhuruf kecil (`http://localhost/tarakotafest/`) memicu `404 Endpoint API tidak ditemukan` akibat pencocokan prefix `str_starts_with` yang sensitif huruf besar/kecil. | `api/index.php` | Diubah menggunakan `strncasecmp()` dan regex case-insensitive `#^.*?/api(?=/|$)(.*)$#i`; teruji di commit `eb3fefc`. | **RESOLVED** |
| **Menengah (P2)** | Duplikasi 7 blok kueri SQL `SELECT ... FROM transaksi_tiket JOIN ...` di `TransactionController` menyulitkan perawatan konsistensi kolom `remaining_seconds`. | `api/Controllers/TransactionController.php` | Direfaktor menggunakan helper tunggal `baseSelectFrom()` & `findRawRow()` tanpa mengubah kontrak JSON API. | **RESOLVED** |
