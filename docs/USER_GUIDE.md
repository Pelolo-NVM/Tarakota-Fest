# PANDUAN PENGGUNA (USER GUIDE) — TARAKOTA FEST 2026

Panduan ini disusun dari sudut pandang pengguna agar pengunjung festival dan panitia pengelola dapat menjalankan seluruh fitur aplikasi dengan mudah.

---

## 1. Peran Pengguna & Hak Akses

| Peran | Hak Akses Utama | Halaman Akses |
|---|---|---|
| **Tamu (Belum Login)** | Melihat beranda, jadwal panggung, katalog tiket, melakukan pemesanan tamu, melacak status pesanan, dan mendaftarkan audisi band. | `index.html`, `jadwal.html`, `pemesanan.html`, `daftar-band.html` |
| **Pengunjung Terdaftar (`user`)** | Seluruh akses tamu **ditambah** *auto-fill* formulir checkout, riwayat pesanan tersinkron otomatis, timer hold 15 menit, unggah bukti transfer, dan akses **E-Pass QR** di menu *Tiket Saya*. | Semua halaman publik + `login.html`, `register.html`, `tiket-saya.html` |
| **Administrator Panitia (`admin`)** | Akses penuh portal backoffice: melihat analitik festival, tambah/edit/arsipkan event, memverifikasi pembayaran tiket, mengkurasi band ke jadwal resmi, dan mengelola user RBAC. | `admin/login.html`, `admin/dashboard.html` |

---

## 2. Akun Uji Coba / Demo Lokal (Seed Database)

| Peran | Email | Kata Sandi | Keterangan |
|---|---|---|---|
| **Admin Utama** | `admin@tarakota.id` | `tarakota2026` | Pengelola event, verifikasi transfer, kurasi band, manajemen user |
| **Pengunjung Demo** | `raka.pratama@example.com` | `tarakota2026` | Memiliki tiket berstatus `paid` siap tampil di dompet *Tiket Saya* |

---

## 3. Alur Pengguna: Pengunjung / Pembeli Tiket

### A. Masuk atau Mendaftar Akun Baru
1. Buka halaman utama `index.html` lalu klik tombol **Daftar** (`register.html`) atau **Masuk** (`login.html`) di bilah navigasi atas.
2. Isi **Nama Lengkap**, **Email**, dan **Kata Sandi** (minimal 6 karakter). *(Catatan: Tersedia juga tombol **"Masuk Otomatis Akun Demo (Raka Pratama)"** pada halaman login untuk pengujian cepat).*
3. Setelah masuk, chip identitas Anda (inisial, nama, role, dan email) akan muncul di bilah navigasi kanan atas sebagai penanda sesi aktif.

### B. Memesan Tiket & Mengunci Kuota 15 Menit
1. Buka menu **Pemesanan** (`pemesanan.html`).
2. Pilih kategori tiket yang masih memiliki kuota tersedia lalu klik tombol **Pilih Event**.
3. Pada modal checkout, pastikan **Nama**, **Email**, **Nomor WhatsApp (9–18 digit)**, dan **Jumlah Tiket (1–10)** sudah benar. Anda boleh langsung mengunggah bukti transfer saat checkout atau mengunggahnya belakangan.
4. Klik **Kunci Kuota & Lanjut ke Pembayaran**.
5. **Hasil:** Kuota tiket langsung terkunci untuk Anda selama **15 menit** dan sistem menampilkan **Total Nominal Transfer Tepat** beserta **3 digit kode unik** (contoh `Rp 350.412`). Tagihan ini tetap tersimpan meskipun halaman di-refresh.

### C. Mengunggah Bukti Transfer & Melihat E-Pass QR (`Tiket Saya`)
1. Klik menu **Tiket Saya** (`tiket-saya.html`).
2. Pada kartu tiket berstatus **Pending**, perhatikan sisa waktu hitung mundur dan nominal transfer presisi.
3. Klik **Unggah Bukti Bayar Sekarang** (atau *drag-and-drop* foto struk/screenshot m-banking PNG/JPG/WEBP maksimal 2 MB) lalu klik **Kirim Bukti Pembayaran**.
4. Setelah Admin menyetujui pembayaran, kartu Anda otomatis berubah menjadi **Paid (Terverifikasi)** lengkap dengan **QR Code** dan **Gate Pass Code (`TKF26-XXXXXXXX`)** yang dapat dicetak melalui tombol **Cetak E-Pass**.

### D. Mendaftarkan Band Audisi
1. Buka menu **Daftar Band** (`daftar-band.html`).
2. Lengkapi **Nama Band**, **Genre**, **Kota Asal**, **Nomor WhatsApp**, **Link Demo Lagu (wajib diawali `https://` atau `http://`)**, dan **Profil Singkat**.
3. Klik **Daftarkan Band untuk Audisi**. Band yang lolos kurasi oleh panitia akan otomatis tampil di menu **Jadwal** (`jadwal.html`).

### E. Keluar (Logout)
- Klik tombol **Keluar** di bilah navigasi atas (atau di dalam menu mobile) untuk menutup sesi dengan aman.

---

## 4. Alur Pengguna: Administrator Backoffice

1. Klik tautan **Portal Admin** di footer halaman publik (atau buka `admin/login.html`). *Seluruh akses portal admin wajib melewati halaman login ini tanpa pengecualian.*
2. Masukkan email dan kata sandi akun ber-role `admin` (`admin@tarakota.id` / `tarakota2026`). *(Akun `user` biasa akan ditolak dengan pesan Akses Ditolak 403).*
3. Di **Dashboard Admin** (`admin/dashboard.html`):
   - **Tab 1 — Ringkasan Analitik:** Pantau total pendapatan terverifikasi, potensi pendapatan pending, jumlah tiket terjual, dan antrean verifikasi.
   - **Tab 2 — Manajemen Event:** Klik **+ Tambah Event** untuk membuat kategori tiket baru, **Edit** untuk memperbarui harga/kuota, ubah status (`active`/`cancelled`/`completed`), atau **Arsipkan** (Soft Delete).
   - **Tab 3 — Verifikasi Transaksi:** Klik **Periksa Bukti** pada transaksi pending untuk mencocokkan foto struk dan nominal unik, lalu pilih **Setujui Pembayaran (`paid`)** atau **Tolak & Kembalikan Kuota (`cancelled`)**.
   - **Tab 4 — Kurasi Band:** Tinjau tautan demo band (`reviewed`), terima ke jadwal panggung (`accepted` + centang publikasi ke jadwal), atau tolak (`rejected`).
   - **Tab 5 — Manajemen User:** Cari/filter pengguna terdaftar berdasarkan role (`admin`/`user`), tambahkan akun baru, atau aktif/nonaktifkan akun.
4. Klik **Keluar (Logout)** di sidebar kiri bawah saat selesai bertugas.

---

## 5. Masalah Umum & Solusi

| Gejala / Kendala | Penyebab Umum | Cara Mengatasi |
|---|---|---|
| Muncul pesan *"Gagal menghubungi server API"* | Layanan **Apache / MySQL** di Laragon belum dinyalakan. | Buka Laragon 5 lalu klik **Start All**, pastikan lampu indikator Apache dan MySQL berwarna hijau. |
| Pesanan tiket tiba-tiba berstatus *Kedaluwarsa* | Melewati batas waktu 15 menit tanpa mengunggah bukti transfer. | Kuota telah otomatis dilepas kembali. Buat pesanan baru di menu **Pemesanan**. |
| Upload foto bukti bayar ditolak | Format file bukan PNG/JPG/WEBP atau ukurannya lebih dari 2 MB. | Kompres atau simpan gambar sebagai JPG/PNG di bawah 2 MB sebelum mengunggah ulang. |
| Gagal login di **Portal Admin** dengan pesan 403 | Akun yang dipakai masih ber-role `user` (pengunjung biasa). | Gunakan akun administrator resmi (`admin@tarakota.id`) pada halaman `admin/login.html`. |
