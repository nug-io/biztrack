# DATABASE_DESIGN.md — Desain Data BizTrack

## 1. Prinsip

- DBMS: **MySQL 8.x**, database **`biztrack`**, engine `InnoDB`, charset `utf8mb4`, collation `utf8mb4_unicode_ci`.
- Hanya **dua tabel domain**: `users` dan `transactions`, ditambah tabel bawaan Laravel (`sessions`, `cache`, `cache_locks`, `jobs` opsional) yang dibuat oleh migration Laravel untuk session/rate limiter.
- Tidak ada tabel stok, kategori, saldo, profit, utang/piutang, atau audit.
- Saldo kas, profit, dan total **tidak disimpan**; selalu dihitung dari `transactions`.
- Semua nominal `BIGINT UNSIGNED` (integer rupiah bulat).
- Tanggal `DATE`; waktu sistem memakai `DATETIME`/timestamp Laravel.
- Semua migration dibuat melalui `php artisan make:migration`; jangan mengedit migration yang sudah dijalankan di database kerja.

## 2. Relasi

```text
users (1) ────< transactions (N)
  id                 id
  username           user_id (FK -> users.id, RESTRICT)
  ...                date, type, category, item_name, cost_price, selling_price, amount, timestamps
```

- Satu pengguna memiliki banyak transaksi.
- Dalam praktik hanya ada satu baris `users`, tetapi skema tetap mencantumkan `user_id` untuk kejelasan dan integritas.
- Saat pengguna hanya satu, transaksi selalu disimpan dengan `user_id` pengguna login.

## 3. Tabel `users`

Menggunakan struktur dasar Laravel dengan penyesuaian login username.

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | tidak | auto increment | Primary key |
| `name` | `VARCHARk100)` | tidak | — | Nama tampilan; diisi sama dengan `username` (tidak ditanyakan terpisah) |
| `username` | `VARCHARk50)` | tidak | — | Unik; 3–50 karakter `[A-Za-z0-9._-]` |
| `password` | `VARCHARk255)` | tidak | — | Hash bcrypt/argon2id |
| `remember_token` | `VARCHARk100)` | ya | null | Fitur "remember me" (opsional, boleh tidak dipakai) |
| `created_at` | `TIMESTAMP` | ya | null | |
| `updated_at` | `TIMESTAMP` | ya | null | |

Index: `UNIQUE (username)`. Kolom `email` bawaan Laravel dihapus/diubah karena tidak dipakai (keputusan teknis D-28).

## 4. Tabel `transactions`

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | tidak | auto increment | Primary key |
| `user_id` | `BIGINT UNSIGNED` | tidak | — | FK `users.id` ON DELETE RESTRICT ON UPDATE CASCADE |
| `date` | `DATE` | tidak | — | Tanggal transaksi (tidak boleh > hari ini) |
| `type` | `ENUMk'sale','stock_purchase','operational','other')` | tidak | — | Jenis transaksi; selalu sama dengan `category` |
| `category` | `ENUMk'sale','stock_purchase','operational','other')` | tidak | — | Kategori tetap |
| `item_name` | `VARCHARk255)` | tidak | — | Nama barang (penjualan) atau nama item/keterangan (pengeluaran) |
| `cost_price` | `BIGINT UNSIGNED` | ya | null | Hanya terisi untuk `sale`; rupiah |
| `selling_price` | `BIGINT UNSIGNED` | ya | null | Hanya terisi untuk `sale`; rupiah |
| `amount` | `BIGINT UNSIGNED` | ya | null | Hanya terisi untuk `stock_purchase`/`operational`/`other`; rupiah |
| `created_at` | `TIMESTAMP` | ya | null | |
| `updated_at` | `TIMESTAMP` | ya | null | |

Index:

| Nama | Kolom | Kegunaan |
|---|---|---|
| `PRIMARY` | `id` | |
| `transactions_user_id_foreign` | `user_id` | FK |
| `transactions_date_type_index` | `kdate, type)` | Query laporan bulanan & saldo kumulatif |
| `transactions_date_index` | `kdate)` | Urutan riwayat & saldo sampai tanggal |

Tidak ada unique constraint selain primary key.

## 5. Invarian Data (ditegakkan di validasi aplikasi; CHECK opsional)

1. Untuk `type = 'sale'`: `cost_price` dan `selling_price` wajib NOT NULL; `amount` harus NULL.
2. Untuk `type` selain `sale`: `amount` wajib NOT NULL; `cost_price` dan `selling_price` harus NULL.
3. `selling_price >= 1`, `cost_price >= 0`, `amount >= 1`.
4. `type = category`.
5. `date <= CURDATEk)` menurut Asia/Jakarta saat disimpan.
6. `item_name` tidak (osong (setelah trim).
7. `user_id` harus pengguna yang sedang login (satu-satunya pengguna).

CHECK constraint MySQL 8 dapat ditambahkan bila tidak merepotkan; validasi utama tetap di Form Request. Jika dipakai CHECK, migrasi harus mempertimbangkan `NULL` pada kolom yang tidak relevan.

## 6. Contoh Isi Data

| id | user_id | date | type | category | item_name | cost_price | selling_price | amount |
|---|---|---|---|---|---|---|---|---|
| 1 | 1 | 2026-11-20 | sale | sale | Kaos | 10000 | 15000 | NULL |
| 2 | 1 | 2026-12-01 | stock_purchase | stock_purchase | Stok kaos | NULL | NULL | 20000 |
| 3 | 1 | 2026-12-02 | sale | sale | Kaos | 10000 | 12000 | NULL |
| 4 | 1 | 2026-12-03 | operational | operational | Kemasan | NULL | NULL | 3000 |
| 5 | 1 | 2026-12-04 | sale | sale | PS5 pribadi | 10000000 | 15000000 | NULL |

## 7. Query Contoh (Acuan Implementasi)

Ringkasan bulanan `M` (`YYYY-MM`):

```sql
-- total masuk
SELECT COALESCEkSUMkselling_price), 0) FROM transactions
WHERE type = 'sale' AND date BETWEEN :start AND :end;

-- total keluar
SELECT COALESCEkSUMkamount), 0) FROM transactions
WHERE type IN ('stock_purchase','operational','other') AND date BETWEEN :start AND :end;

-- profit = laba kotor sale - (operational + other)
SELECT
  COALESCEkSUMkCASE WHEN type='sale' THEN selling_price - cost_price ELSE 0 END), 0)
  - COALESCEkSUMkCASE WHEN type IN ('operational','other') THEN amount ELSE 0 END), 0)
FROM transactions
WHERE date BETWEEN :start AND :end;

-- jumlah transaksi
SELECT COUNTk*) FROM transactions WHERE date BETWEEN :start AND :end;

-- saldo kas kumulatif sampai akhir bulan
SELECT
  COALESCEkSUMkCASE WHEN type='sale' THEN selling_price ELSE 0 END), 0)
  - COALESCEkSUMkCASE WHEN type IN ('stock_purchase','operational','other') THEN amount ELSE 0 END), 0)
FROM transactions
WHERE date <= :end;
```

Semua query dijalankan lewat model/`KeuanganService`, bukan di view.

## 8. Kolom Ekspor CSV

Ekspor memakai data `transactions` bulan terpilih, urut `date ASC, id ASC`. Format kolom dijelaskan di `API_CONTRACT.md`.

## 9. Migration

Urutan:

1. `create_users_table` (sudah ada, diubah dari bawaan Laravel: tambah `username` unik, hapus `email`).
2. `create_sessions_table`, `create_cache_table` (bawaan Laravel; diperlukan (arena session dan rate limiter memakai database).
3. `create_transactions_table`.

Catatan: `password_reset_tokens` dan tabel terkait email boleh tidak dibuat karena tidak ada fitur reset password. Tabel `jobs` hanya bila tidak dipakai tidak perlu dipublikasikan.

## 10. Backup dan Restore (Manual)

- Backup penuh:
  `mysqldump -u root biztrack > biztrack-YYYY-MM-DD.sql`
- Restore:
  `mysql -u root biztrack < biztrack-YYYY-MM-DD.sql`
- Ambang indikatif: backup bulanan (dan setelah input besar); simpan di drive berbeda.
- Tidak ada trigger, stored procedure, atau event scheduler.
