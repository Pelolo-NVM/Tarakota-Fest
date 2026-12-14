# LAPORAN CODE REVIEW & REFACTORING — TARAKOTA FEST 2026 (MODUL 15)

**Objek Review:** Proyek Full-Stack **Tarakota Fest 2026** (Commit Range `b92a186..HEAD` pada branch `main`)  
**Standar Checklist:** Kebenaran (*Correctness*), Keterbacaan (*Readability*), Keamanan (*Security*), & Pemeliharaan (*Maintainability*).

---

## 1. Catatan Code Review (3+ Komentar Actionable — Langkah D.2 & Latihan E.1)

Seluruh komentar berfokus pada risiko kode, kejelasan lokasi, dampak nyata ke aplikasi, dan solusi teknis konkret tanpa mengubah fitur besar:

### Komentar 1 — Risiko Error PDO `HY093` & Celah Akses Langsung (`UserController.php`)
- **Lokasi:** [`api/Controllers/UserController.php`](../api/Controllers/UserController.php) baris `1-25`
- **Temuan & Dampak:**
  1. Berkas `UserController.php` belum memiliki penjaga konstanta `if (!defined('TARAKOTA_APP'))`, tidak konsisten dengan seluruh controller lain jika suatu saat konfigurasi server mengizinkan eksekusi file di luar router.
  2. Kueri pencarian `WHERE (nama LIKE :search OR email LIKE :search)` menggunakan nama placeholder `:search` dua kali dalam satu statement, padahal `config/database.php` mengaktifkan mode strict native prepares (`PDO::ATTR_EMULATE_PREPARES => false`). Hal ini dapat melempar exception `SQLSTATE[HY093]: Invalid parameter number` ketika admin mengetik kata kunci di tab *Manajemen User*.
  3. Parameter filter `$_GET['role']` tidak mengembalikan status `400 Bad Request` saat diberi nilai tidak sah.
- **Saran Perbaikan Actionable:** Tambahkan guard `TARAKOTA_APP`, pisahkan parameter menjadi `:s_nama` dan `:s_email`, dan validasi whitelist role (`all`, `admin`, `user`) dengan `Response::error(400, ...)`.
- **Status Tindak Lanjut:** **Diperbaiki** dan diverifikasi melalui test case otomatis `TC-17` (`GET /api/users?search=raka&role=user -> 200 OK`, `?role=superhacker -> 400`).

---

### Komentar 2 — Duplikasi Kueri SQL *Transaction Join* di 7 Method (`TransactionController.php`) [Latihan E.2]
- **Lokasi:** [`api/Controllers/TransactionController.php`](../api/Controllers/TransactionController.php) pada method `myTickets()`, `list()`, `show()`, `lookup()`, `create()`, `uploadProof()`, dan `verify()`.
- **Temuan & Dampak:** Struktur `SELECT t.kode_transaksi, e.kode_event, ... CASE WHEN t.expires_at ... INNER JOIN users ... INNER JOIN events ...` sepanjang ~10 baris diulang persis sebanyak **7 kali** di dalam satu kelas controller. Saat terjadi penyesuaian kolom baru (misal penambahan kolom `remaining_seconds` di Modul 14), kelalaian memperbarui salah satu tempat dapat menyebabkan ketidakcocokan data antara endpoint checkout dan halaman dompet *Tiket Saya*.
- **Saran Perbaikan Actionable:** Ekstrak helper internal `private static function baseSelectFrom(): string` dan `private static function findRawRow(PDO $pdo, string $column, string|int $value): ?array` agar seluruh method memakai satu sumber definisi kueri (*Single Source of Truth*) tanpa mengubah struktur payload JSON maupun perilaku API.
- **Status Tindak Lanjut:** **Direfaktor** (mengurangi 61 baris duplikasi SQL secara bersih) dan diverifikasi lulus uji regresi tanpa perubahan perilaku.

---

### Komentar 3 — Sensitivitas Huruf Besar/Kecil Router URL pada Lingkungan Apache Windows (`api/index.php`)
- **Lokasi:** [`api/index.php`](../api/index.php) baris `35-43`
- **Temuan & Dampak:** Pemotongan prefix `$scriptDir` memakai `str_starts_with($route, $scriptDir)` yang bersifat *case-sensitive*. Ketika pengguna mengakses aplikasi melalui URL huruf kecil `http://localhost/tarakotafest/` di Windows Apache, `REQUEST_URI` (`/tarakotafest/api/...`) gagal dicocokkan dengan `SCRIPT_NAME` (`/TarakotaFest/api/...`), sehingga seluruh endpoint API membalas `404 Endpoint API tidak ditemukan`.
- **Saran Perbaikan Actionable:** Gunakan perbandingan *case-insensitive* (`strncasecmp()`) dengan pengecekan batas segmen path `/` serta regex fallback `#^.*?/api(?=/|$)(.*)$#i`.
- **Status Tindak Lanjut:** **Diperbaiki** pada commit `eb3fefc` dan diuji terhadap variasi URL `TarakotaFest`, `tarakotafest`, `TARAKOTAFEST`, serta `tarakotafest.test`.

---

### Komentar 4 — Sinkronisasi Zona Waktu PHP–MySQL & Payload Konsisten `/api/my-tickets`
- **Lokasi:** [`config/database.php`](../config/database.php) & [`api/Controllers/TransactionController.php`](../api/Controllers/TransactionController.php)
- **Temuan & Dampak:** Perbedaan default timezone PHP (`UTC`) terhadap MySQL sistem (`+08:00`) membuat order yang baru dibuat langsung terbaca `expired` saat cleanup, sementara response `/api/my-tickets` sebelumnya mengembalikan array datar bukan `{ items: [...] }` seperti endpoint koleksi lain.
- **Saran Perbaikan Actionable:** Kunci timezone aplikasi ke `Asia/Makassar` + `SET time_zone = '+08:00'`, hitung jatuh tempo via `DATE_ADD(NOW(), INTERVAL 15 MINUTE)`, dan seragamkan output `/api/my-tickets` ke `{ items: [...] }`.
- **Status Tindak Lanjut:** **Diperbaiki** pada commit `c5c5018` dan lulus `TC-11`.

---

## 2. Bukti Refactoring *Before–After* Tanpa Mengubah Perilaku (`Latihan E.2`)

### Sebelum Refactor (Duplikasi 7 Kali di `TransactionController.php`):
```php
// Diulang di myTickets(), list(), show(), lookup(), create(), uploadProof(), verify()
$fetch = $pdo->prepare(
    'SELECT t.kode_transaksi, e.kode_event, e.nama AS event_title, e.harga AS unit_price,
            u.nama AS buyer_name, u.email AS buyer_email, t.no_wa,
            t.jumlah_tiket, t.total_harga, t.kode_unik, t.bukti_bayar_url, t.bukti_nama_asli,
            t.status, t.expires_at,
            CASE WHEN t.expires_at IS NOT NULL THEN GREATEST(0, TIMESTAMPDIFF(SECOND, NOW(), t.expires_at)) ELSE 0 END AS remaining_seconds,
            t.catatan_admin, t.created_at
     FROM transaksi_tiket t
     INNER JOIN users u ON u.id = t.user_id
     INNER JOIN events e ON e.id = t.event_id
     WHERE t.id = :id LIMIT 1'
);
```

### Sesudah Refactor (Single Helper + Behavior Identik):
```php
private static function baseSelectFrom(): string
{
    return 'SELECT t.kode_transaksi, e.kode_event, e.nama AS event_title, e.harga AS unit_price,
                   u.nama AS buyer_name, u.email AS buyer_email, t.no_wa,
                   t.jumlah_tiket, t.total_harga, t.kode_unik, t.bukti_bayar_url, t.bukti_nama_asli,
                   t.status, t.expires_at,
                   CASE WHEN t.expires_at IS NOT NULL THEN GREATEST(0, TIMESTAMPDIFF(SECOND, NOW(), t.expires_at)) ELSE 0 END AS remaining_seconds,
                   t.catatan_admin, t.created_at
            FROM transaksi_tiket t
            INNER JOIN users u ON u.id = t.user_id
            INNER JOIN events e ON e.id = t.event_id';
}

private static function findRawRow(PDO $pdo, string $column, string|int $value): ?array
{
    $stmt = $pdo->prepare(self::baseSelectFrom() . " WHERE {$column} = :val LIMIT 1");
    $stmt->execute(['val' => $value]);
    $row = $stmt->fetch();
    return is_array($row) ? $row : null;
}
```
> **Verifikasi Pasca-Refactor:** Linter `php -l` bersih tanpa error, seluruh endpoint transaksi (`/my-tickets`, `/transactions`, `/transactions/lookup`, `/transactions/{id}`) mempertahankan kontrak JSON identik, dan seluruh test suite regresi lulus.
