# RANCANGAN VIDEO DEMO & REHEARSAL CHECKLIST (8–12 MENIT) — PAS / PERTEMUAN 15–16

Dokumen ini disiapkan sebagai panduan latihan (*rehearsal*) demo individual Pertemuan 15 dan skrip perekaman video demo final Pertemuan 16 (PAS).

- **Nama Mahasiswa:** Febryano Putra
- **NPM:** `2440304020`
- **Program Studi:** S1 Teknik Komputer — Universitas Borneo Tarakan
- **Nama File Target (PAS):** `PAS_PEMWEB_2440304020_FebryanoPutra.mp4`
- **Spesifikasi Video:** Durasi **8–12 menit**, resolusi minimal **720p**, wajah terlihat jelas di awal rekaman, suara jernih, teks kode terbaca, tidak menampilkan password rahasia produksi.

---

## Checklist Persiapan Sebelum Rehearsal / Rekam

- [ ] **Laragon 5 Aktif:** Klik **Start All** (Apache & MySQL berjalan hijau).
- [ ] **Database Lokal Siap:** `tarakota_fest_2026` terisi data realistis (`EVT-01..03`, `SCH-01..05`, `TRX-2026-0001..0002`, `BND-001..002`), plus file backup [`database/backup_tarakota_fest_2026.sql`](../database/backup_tarakota_fest_2026.sql) tersedia sebagai cadangan offline.
- [ ] **Browser & Tab Siap:**
  - Tab 1: `http://localhost/TarakotaFest/index.html` (Public Portal)
  - Tab 2: `http://localhost/TarakotaFest/admin/login.html` (Admin Portal Gate)
  - Tab 3: HeidiSQL / Terminal MySQL (`tarakota_fest_2026`)
  - Tab 4: VS Code (membuka `api/index.php`, `api/Controllers/TransactionController.php`, `api/Core/Auth.php`)
  - Tab 5: GitHub Repo `Pelolo-NVM/Tarakota-Fest` & Terminal Git / Test Suite

---

## Rundown & Skrip Demo Terstruktur (10 Menit Ideal)

### Segmen 1 — Pembukaan & Konteks Masalah (`0:00 – 1:00`)
- **Kamera:** Wajah terlihat jelas di sudut layar / layar penuh pembuka.
- **Poin Bicara:**
  - Perkenalkan diri: *"Halo, saya Febryano Putra, NPM 2440304020, S1 Teknik Komputer Universitas Borneo Tarakan."*
  - Perkenalkan proyek: **Tarakota Fest 2026** — platform manajemen tiket konser pantai & audisi band indie pesisir.
  - Jelaskan masalah yang diselesaikan: mencegah *overbooking* saat rebutan tiket terakhir, mencegah kebingungan verifikasi transfer manual lewat kode unik 3 digit + batas hold 15 menit, serta menyediakan dompet E-Pass QR bagi penonton dan portal kurasi band bagi panitia UMKM/festival lokal.

### Segmen 2 — Demo Aplikasi End-to-End (`1:00 – 5:00`)
- **Publik & Autentikasi (`1:00 – 2:30`):**
  1. Tunjukkan `index.html`, lalu pindah ke `jadwal.html` dan uji filter **Hari / Stage / Genre / Pencarian**.
  2. Login sebagai pengunjung di `login.html` (pakai akun demo `raka.pratama@example.com` atau daftar akun baru). Tunjukkan **Chip Identitas Login** tampil di navbar atas.
  3. Masuk ke `pemesanan.html`, pilih event, masukkan jumlah valid (`1`), lalu klik **Kunci Kuota**. Tunjukkan **tagihan real-time hold 15 menit & 3 digit kode unik**, lalu tekan `F5` (refresh) untuk membuktikan tagihan tetap tersimpan.
  4. Buka **Tiket Saya** (`tiket-saya.html`), unggah gambar bukti transfer pada kartu pending, dan perlihatkan kartu tiket `paid` dengan **QR Code & Gate Pass `TKF26-...`**.
- **Portal Admin, Hak Akses & CRUD + Validasi (`2:30 – 5:00`):**
  5. Uji coba keamanan akses: dalam kondisi login sebagai `user`, klik **Portal Admin** di footer -> tunjukkan sistem berhenti di `admin/login.html` (tidak tembus!), lalu coba login memakai email `user` -> tunjukkan pesan penolakan **403 Forbidden**.
  6. Login resmi sebagai admin (`admin@tarakota.id` / `tarakota2026`) ke `admin/dashboard.html`.
  7. Tunjukkan **Ringkasan Analitik**, lalu di tab **Manajemen Event** lakukan:
     - **Validasi Gagal (`422`):** Coba submit event dengan nama kosong / harga `-1` -> tunjukkan pesan error per kolom.
     - **CRUD Lengkap:** Tambah 1 event baru -> Edit harga (`PATCH`) -> Arsipkan (*Soft Delete*) dengan dialog konfirmasi.
  8. Tunjukkan tab **Verifikasi Transaksi** & **Kurasi Band** (`daftar-band.html` -> `accepted` masuk ke `jadwal.html`).

### Segmen 3 — Basis Data Relasional (`5:00 – 6:00`)
- Buka HeidiSQL atau terminal MySQL (`SHOW TABLES;` & `DESCRIBE transaksi_tiket;`).
- Tunjukkan 5 tabel utama: `users`, `events`, `transaksi_tiket`, `pendaftaran_band`, `jadwal_panggung`.
- Jelaskan **Primary Key (`id`, `kode_event`, `kode_transaksi`)** dan **Foreign Key** (`transaksi_tiket.user_id -> users.id`, `transaksi_tiket.event_id -> events.id`, `jadwal_panggung.band_id -> pendaftaran_band.id`) dengan `ON DELETE RESTRICT / SET NULL`.

### Segmen 4 — Penjelasan 2 Bagian Kode Penting (`6:00 – 8:00`)
- Buka VS Code dan jelaskan alur **Input -> Proses -> Output** pada 2 komponen kritis:
  1. **Bagian Kode 1 — Transaksi Atomik & Locking Kuota ([`api/Controllers/TransactionController.php`](../api/Controllers/TransactionController.php)):**
     - *Input:* FormData checkout (`eventId`, `qty`, `buyerPhone`, opsional `proofFile`).
     - *Proses:* `cleanupExpiredOrders()`, validasi `Validator`, `$pdo->beginTransaction()`, kunci baris `SELECT ... FOR UPDATE`, kurangi `sisa_kuota` secara atomik, generate 3-digit `kode_unik`, dan set jatuh tempo `DATE_ADD(NOW(), INTERVAL 15 MINUTE)`.
     - *Output:* `Response::ok(201, ...)` mengembalikan JSON transaksi dengan `remainingSeconds` presisi zona WITA `+08:00`.
  2. **Bagian Kode 2 — Otorisasi RBAC, CSRF, & Admin Gate ([`api/Core/Auth.php`](../api/Core/Auth.php) & [`api/Controllers/AuthController.php`](../api/Controllers/AuthController.php)):**
     - *Input:* Session cookie `HttpOnly` + header HTTP `X-CSRF-Token`.
     - *Proses:* `Auth::requireRole(['admin'])` memeriksa sesi dan peran admin, lalu otomatis memanggil `Auth::requireCsrf()` menggunakan `hash_equals()` terhadap token `random_bytes(32)`.
     - *Output:* Jika tidak login -> `401`; jika role `user` atau token CSRF salah -> `403 Forbidden`; jika sah -> lanjut eksekusi controller.

### Segmen 5 — Bukti Keamanan, Testing Otomatis, & Responsif `320px` (`8:00 – 10:00`)
- Jalankan langsung di terminal Laragon:
  ```bash
  php tests/functional_regression_test.php
  php tests/security_audit_test.php
  ```
- Tunjukkan seluruh **17/17 Functional & Regression** dan **14/14 Security Audit** berstatus `[PASS]`.
- Buka Chrome DevTools -> toggle Device Toolbar lebar **`320px`** pada halaman `pemesanan.html` & `tiket-saya.html` -> tunjukkan tata letak rapi **tanpa horizontal scroll**.

### Segmen 6 — Riwayat Git, Tag `v1.0.0-rc1`, & Penutup (`10:00 – 11:30`)
- Di terminal atau GitHub browser, tampilkan:
  - `git log --oneline -n 10` dan `git tag -v v1.0.0-rc1` (atau `git show v1.0.0-rc1 --stat`).
  - Dokumentasi lengkap di repo (`README.md`, `docs/api.md`, `docs/USER_GUIDE.md`, `TEST_PLAN.md`, `DEPLOYMENT.md`, `AI_USAGE_LOG.md`) dan status GitHub Actions CI.
- Sebutkan secara jujur kekurangan & rencana pengembangan ke depan (misalnya integrasi *payment gateway* real-time Midtrans/Xendit dan *rate limiting* brute-force login berbasis IP) serta tutup presentasi dengan salam.

---

## Rencana Demo Cadangan (Fallback Lokal)
Jika koneksi internet mati saat presentasi/rekam di kampus:
1. Aplikasi **100% tetap berjalan offline** di `http://localhost/TarakotaFest/` menggunakan **Laragon 5 (Apache + PHP 8.4 + MySQL 8.4)** karena seluruh aset SVG, CSS, JS, dan backend API berjalan lokal.
2. Backup database tersedia di [`database/backup_tarakota_fest_2026.sql`](../database/backup_tarakota_fest_2026.sql) dan dapat di-restore dalam 2 detik melalui HeidiSQL / MySQL CLI bila data uji perlu di-reset ke kondisi awal.
