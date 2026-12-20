# TECHNICAL_SPECIFICATION.md — Spesifikasi Teknis BizTrack

## 1. Ringkasan Teknologi

| Komponen | Pilihan |
|---|---|
| Bahasa | PHP 8.4.2 (terpasang di `D:\dev\laragon\bin\php\php-8.4.2-nts-Win32-vs17-x64`); alternatif PHP 8.2.28 di Laragon yang sama |
| Framework | Laravel versi stabil terbaru yang kompatibel dengan PHP di Laragon |
| Database | MySQL 8.0.42 (`D:\dev\laragon\bin\mysql\mysql-8.0.42-winx64`), nama database `biztrack` |
| Tampilan | Blade + CSS lokal (`public/css/app.css`) + JS lokal (`public/js/app.js`) |
| Autentikasi | Session Laravel (guard `web`), password hash `bcrypt`/`argon2id` bawaan Laravel |
| Ekspor | CSV streaming UTF-8 BOM |
| Testing | PHPUnit via `php artisan test`, SQLite in-memory untuk test |
| Frontend tooling | Tidak ada (tanpa Node/npm/Vite; aset ditulis lokal) |
| Package tambahan | Tidak ada (hanya dependensi default Laravel) |

**Keputusan teknis default yang diambil agar tidak menebak (D-24, D-25, D-31 di `DECISIONS.md`):** aset lokal tanpa npm/AdminLTE, tanpa REST API JSON, UI mobile-first sederhana. Semua dapat diubah bila pengguna meminta.

## 2. Arsitektur

Aplikasi monolit Laravel server-rendered:

```text
Browser HP ──Wi-Fi rumah──┐
                          ├──> Laravel (artisan serve / Laragon) di laptop ──> MySQL lokal (biztrack)
Browser laptop ──localhost┘
```

- **Satu proses aplikasi** di laptop. Laragon menjalankan MySQL; aplikasi dijalankan lewat `php artisan serve --host=0.0.0.0 --port=8000` atau virtual host Laragon.
- **Blade** merender halaman; form mengirim HTTP POST/PUT/DELETE lalu redirect (PRG: Post/Redirect/Get).
- **`App\Services\KeuanganService`** satu-satunya tempat rumus keuangan.
- Tidak ada queue, job, cache eksternal, WebSocket, atau service terpisah.

### Alur Request

1. HTTP request masuk ke `routes/web.php`.
2. Middleware: `web` (session, CSRF), `auth` untuk halaman internal, dan `guest` untuk login/setup.
3. Route -> Controller -> Form Request (validasi) -> `KeuanganService`/Model -> redirect/response.
4. View Blade memakai layout `layouts/app.blade.php` (internal) atau `layouts/auth.blade.php` (login/setup).

## 3. Struktur Direktori (Target)

```text
app/
  Http/
    Controllers/
      SetupController.php
      LoginController.php
      DashboardController.php
      TransactionController.php
      ExportController.php
    Middleware/
      RedirectIfNoUser.php      (mengarahkan (e /setup bila belum ada akun)
    Requests/
      SetupRequest.php
      LoginRequest.php
      StoreSaleRequest.php
      StoreExpenseRequest.php
      UpdateSaleRequest.php
      UpdateExpenseRequest.php
      MonthlyReportRequest.php
  Models/
    User.php
    Transaction.php
  Services/
    KeuanganService.php
database/
  migrations/
    xxxx_create_users_table.php            (bawaan Laravel, disesuaikan)
    xxxx_create_transactions_table.php
    xxxx_create_sessions_table.php         (bawaan Laravel)
    xxxx_create_cache_table.php            (bawaan Laravel, untuk rate limiter)
public/
  css/app.css
  js/app.js
resources/views/
  layouts/app.blade.php
  layouts/auth.blade.php
  auth/setup.blade.php
  auth/login.blade.php
  dashboard/index.blade.php
  transactions/index.blade.php
  transactions/sale-form.blade.php
  transactions/expense-form.blade.php
routes/web.php
tests/Unit/KeuanganServiceTest.php
tests/Feature/...
```

## 4. Komponen Inti

### 4.1 KeuanganService

Method wajib (parameter `int $year, int $month` atau bulan `YYYY-MM`):

| Method | Keluaran |
|---|---|
| `monthlySummary(int $year, int $month): array` | `total_in`, `total_out`, `profit`, `cash_balance`, `transaction_count`, `cash_balance_negative` (bool) |
| `cashBalanceOn(string $date): int` | total masuk − total keluar untuk transaksi dengan `date <= $date` |
| `cashBalanceAsOfToday(): int` | `cashBalanceOn(today Asia/Jakarta)` |
| `saleProfit(int $costPrice, int $sellingPrice): int` | `selling_price - cost_price` |

Aturan implementasi:

- Semua nilai `int` rupiah.
- Rentang bulan: `Carbon::create($year, $month, 1)->startOfMonth()` s.d. `endOfMonth()` dengan timezone `Asia/Jakarta`.
- Query agregasi langsung ke `transactions` (tanpa (olom tersimpan).
- Definisi resmi ada di `BUSINESS_RULES.md` bagian 5.

### 4.2 Transaction Model

- `$fillable`: `date`, `type`, `category`, `item_name`, `cost_price`, `selling_price`, `amount`.
- `$casts`: `date` => `date:Y-m-d`, `cost_price`/`selling_price`/`amount` => `integer`.
- Scope: `scopeInMonth($query, int $year, int $month)`, `scopeOfType($query, string $type)`.
- Label kategori disediakan lewat konstanta/helper (mis. `Transaction::CATEGORY_LABELS`).

### 4.3 Format Uang dan Tanggal

- Helper Blade/static: `format_rupiah(int $value): string` → `Rp3.500`, negatif `-Rp3.500` (tanda minus di depan).
- Tanggal tampil `d/m/Y`.
- Semua output uang memakai helper ini; input angka hanya menerima digit (tanpa titik/koma).

### 4.4 Ekspor CSV

`ExportController` mengembalikan `StreamedResponse` dengan header `Content-Type: text/csv; charset=UTF-8` dan `Content-Disposition: attachment; filename="biztrack-transaksi-YYYY-MM.csv"`. Detail isi di `API_CONTRACT.md`.

## 5. Konfigurasi Laravel

`.env` (contoh struktur; isi `DB_USERNAME`/`DB_PASSWORD` sesuai instalasi Laragon lokal dan JANGAN di-commit):

```dotenv
APP_NAME=BizTrack
APP_ENV=local
APP_KEY=base64:...
APP_DEBUG=true
APP_TIMEZONE=Asia/Jakarta
APP_URL=http://localhost:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=biztrack
DB_USERNAME=<user-mysql-lokal>
DB_PASSWORD=<password-mysql-lokal>

SESSION_DRIVER=database
CACHE_STORE=database
```

- `config/app.php`: `timezone` => env `APP_TIMEZONE`, default `Asia/Jakarta`.
- `phpunit.xml`: `DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:`, `CACHE_STORE=array`, `SESSION_DRIVER=array`.

## 6. Menjalankan Aplikasi

### 6.1 Setup Awal (dilakukan sekali oleh pengguna/agent saat implementasi)

1. Buat database `biztrack` di MySQL Laragon (utf8mb4_unicode_ci).
2. `composer install` (setelah scaffolding).
3. `php artisan key:generate`.
4. Isi `.env` sesuai bagian 5.
5. `php artisan migrate`.
6. Jalankan aplikasi (lihat 6.2).

### 6.2 Menjalankan di Windows / Laragon

Jalankan dari akar repositori (`D:\Dev\repo\dev\biztrack`):

```powershell
$php = 'D:\dev\laragon\bin\php\php-8.4.2-nts-Win32-vs17-x64\php.exe'
& $php artisan serve --host=0.0.0.0 --port=8000
```

- Buka `http://localhost:8000` (atau `http://127.0.0.1:8000`) di browser laptop.
- Bila port 8000 sudah dipakai, ganti `--port` (mis. `8001`) dan sesuaikan `APP_URL`.
- Bila PowerShell memblokir `php`, panggil langsung path `$php` di atas atau gunakan `php` jika sudah ada di `PATH`.
- Database kerja: MySQL `biztrack`; isi `.env` lokal tidak di-commit.
- Setelah aplikasi berjalan, buka `/setup` untuk membuat akun pertama (hanya sekali).

### 6.3 Akses dari HP (Wi-Fi Rumah)

1. Pastikan laptop dan HP terhubung ke Wi-Fi yang sama.
2. Cari IP laptop: `ipconfig` (IPv4). Pada 20 Desember 2026 IP laptop `192.168.1.8` (bisa berubah bila tidak memakai DHCP reservation).
3. Windows Security Firewall → izinkan `php.exe` (Private network) atau buka port TCP 8000 untuk jaringan Private saja.
4. Buka di browser HP: `http://<IP-laptop>:8000` (mis. `http://192.168.1.8:8000`).
5. Disarankan memakai DHCP reservation / IP statis di router agar alamat tidak berubah.

### 6.4 Testing

- `phpunit.xml` memakai SQLite in-memory (`DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:`) dan tidak menyentuh MySQL `biztrack`.
- Di Laragon PHP 8.4.2, ekstensi `pdo_sqlite` dan `sqlite3` masih nonaktif di `php.ini` (`;extension=pdo_sqlite`, `;extension=sqlite3`). Untuk sementara jalankan test dengan menyertakan ekstensi:

```powershell
& $php -d extension=pdo_sqlite -d extension=sqlite3 vendor\bin\phpunit
```

- Alternatif permanen: aktifkan `extension=pdo_sqlite` dan `extension=sqlite3` di `D:\dev\laragon\bin\php\php-8.4.2-nts-Win32-vs17-x64\php.ini`, lalu restart terminal.
- `php artisan test` belum bisa dipakai tanpa ekstensi SQLite aktif karena konfigurasi test memakai SQLite in-memory.

### 6.5 Backup Manual (MySQL)

```powershell
& 'D:\dev\laragon\bin\mysql\mysql-8.0.42-winx64\bin\mysqldump.exe' -u root biztrack > D:\backup\biztrack-2026-12-20.sql
```

- Bila user MySQL punya password, tambahkan `-p` (akan diminta memasukkan password).
- Atau lewat fitur Export/SQL Laragon. Simpan salinan di lokasi lain (flashdisk/cloud pribadi).
- Disarankan backup bulanan dan setelah input besar.

### 6.6 Restore Manual (MySQL)

```powershell
& 'D:\dev\laragon\bin\mysql\mysql-8.0.42-winx64\bin\mysql.exe' -u root biztrack < D:\backup\biztrack-2026-12-20.sql
```

Restore menimpa data saat ini; lakukan saat aplikasi tidak sedang dipakai dan setelah backup data terbaru.

## 7. Keamanan

- Rute internal dalam grup middleware `['web','auth']`; tamu diarahkan ke `/login`.
- Rute login/setup memakai middleware `guest`.
- `SetupController` menolak (redirect (e `/login`) bila `User::count() > 0`.
- Route login diberi `throttle:5,1`.
- Password: `Hash::make`, verifikasi `Hash::check`; minimal 8 karakter.
- Semua form memakai `@csrf`; cookie session `HttpOnly`, `SameSite=lax`.
- Tidak ada CORS, tidak ada API publik, tidak ada upload file.
- Aplikasi dianggap berjalan di jaringan tepercaya pribadi; HTTP tanpa TLS diterima untuk MVP (risiko diterima untuk MVP).
- Validasi seluruh input di server (Form Request); output Blade di-escape.
- Tidak menampilkan pesan error debug di mode produksi; saat dipakai sehari-hari dapat `APP_DEBUG=false`.

## 8. Performa

- Skala ~3.600 transaksi. Query ringkasan memakai agregasi SQL `SUM`/`COUNT` dengan index `(date, type)`.
- Riwayat satu bulan ±100 baris, dirender langsung tanpa pagination.
- Ekspor CSV streaming per baris, bukan mengumpulkan string besar.
- Tidak memerlukan cache.

## 9. Testing

- Unit test `KeuanganServiceTest` tanpa database atau dengan data factory in-memory (SQLite).
- Feature test `RefreshDatabase` pada SQLite in-memory; jangan pernah mengarah ke database MySQL `biztrack`.
- Kasus wajib: lihat `AGENTS.md` bagian 8 dan `TASKS.md` T-11.

## 10. Batasan Implementasi

- Tidak menambah package Composer di luar default Laravel.
- Tidak memakai npm/Node/CDN; CSS/JS ditulis langsung di `public/`.
- Tidak membuat API JSON, tidak memakai AdminLTE/Bootstrap, tidak membuat tabel stok/kategori.
- Tidak menyimpan total/saldo di database.
