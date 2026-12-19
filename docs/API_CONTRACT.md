# API_CONTRACT.md — Kontrak Rute HTTP BizTrack

BizTrack adalah aplikasi web server-rendered (Laravel + Blade). **Tidak ada REST API JSON di MVP.** Dokumen ini mendefinisikan kontrak rute HTTP, parameter, validasi, respons, redirect, dan format CSV yang dipakai halaman aplikasi.

Konvensi umum:

- Base URL: `http://localhost:8000` (laptop) atau `http://<IP-laptop>:8000` (HP).
- Format request: `application/x-www-form-urlencoded` (form HTML).
- Respons sukses: redirect 302 (PRG) dengan flash `success` / `warning`.
- Respons gagal validasi: redirect kembali (422) dengan error per field.
- Semua rute internal memerlukan login; tamu diarahkan ke `GET /login`.
- Semua form wajib CSRF token `_token`.
- Semua request/response tanggal `Y-m-d`, angka tanpa pemisah ribuan.

## 1. Setup dan Autentikasi

### GET /setup

- Middleware: `guest`, cek jumlah pengguna.
- Bila `users` sudah berisi >= 1: redirect ke `/login` (atau `/` jika sudah login).
- Bila kosong: tampilkan form setup (username, password, (onfirmasi password).
- Form: `POST /setup`.

### POST /setup

Input:

| Field | Aturan |
|---|---|
| `username` | wajib, string 3–50, regex `^[A-Za-z0-9._-]+$`, unik di `users` |
| `password` | wajib, string min 8, dikonfirmasi (`password_confirmation`) |

Perilaku: tolak (redirect (e `/login`) bila pengguna sudah ada. Buat user (`name = username`, password hash). Login otomatis. Redirect ke `/` dengan flash sukses.

### GET /login

- Middleware: `guest`.
- Tampilkan form `username`, `password`, checkbox `remember` (opsional).

### POST /login

Input: `username` (wajib), `password` (wajib), `remember` (opsional boolean).
Rate limit: `throttle:5,1` (5 percobaan/menit per username + IP).
Gagal: redirect `/login`, error validasi "Username atau password salah.", input username dipertahankan.
Sukses: regenerate session, redirect ke `/` (atau URL yang dituju sebelumnya).

### POST /logout

- Middleware: `auth`.
- Hapus session, redirect `/login`.

## 2. Ringkasan Bulanan

### GET /

- Middleware: `auth`. Redirect `/setup` hanya bila belum ada pengguna.
- Query `?month=YYYY-MM` (opsional; default bulan berjalan Asia/Jakarta). Format tidak valid -> pakai bulan berjalan (atau 422; implementasi: abaikan dan pakai default).
- Menampilkan:
  - `total_in` (Rp)
  - `total_out` (Rp)
  - `profit` (Rp)
  - `cash_balance` (Rp)
  - `transaction_count` (integer)
  - penanda `cash_balance_negative` (bool) -> tampilan merah + label "Saldo kas negatif"
  - form pemilih bulan `GET /?month=YYYY-MM`
  - tautan Ekspor CSV: `GET /export/csv?month=YYYY-MM`
  - tautan Riwayat: `/transactions?month=YYYY-MM`
  - tombol Catat Penjualan (`/transactions/sale/create`) dan Catat Pengeluaran (`/transactions/expense/create`)

## 3. Transaksi

### GET /transactions

- Query `?month=YYYY-MM` (default bulan berjalan).
- Daftar transaksi bulan tsb, urut `date DESC, id DESC`.
- Menampilkan: tanggal, kategori (label Indonesia), item, nilai:
  - sale: harga beli, harga jual, profit
  - lainnya: nominal keluar
- Tombol Edit (`/transactions/{id}/edit`) dan Hapus (form POST `/transactions/{id}` dengan `_method=DELETE` + (onfirmasi JS).
- Pemilih bulan; tautan ekspor CSV bulan tsb.

### GET /transactions/sale/create

Form penjualan:

| Field | Aturan |
|---|---|
| `date` | wajib, format `Y-m-d`, `<= today Asia/Jakarta` |
| `item_name` | wajib, string 1–255 |
| `cost_price` | wajib, integer, min 0, max 999999999999999 |
| `selling_price` | wajib, integer, min 1, max 999999999999999 |

Default `date` = hari ini. Petunjuk harga beli = harga jual bila tidak diketahui.

### POST /transactions/sale

Validasi di atas. Simpan: `user_id`, `type = category = 'sale'`, `amount = null`. Redirect ke `/transactions?month=<bulan tanggal>` dengan flash sukses; bila `cashBalanceOn(date) < 0`, tambahkan flash warning "Saldo kas per <d/m/Y> menjadi negatif (Rp...). Transaksi tetap disimpan."

### GET /transactions/expense/create

Form pengeluaran:

| Field | Aturan |
|---|---|
| `date` | wajib, `Y-m-d`, `<= today Asia/Jakarta` |
| `category` | wajib, salah satu `stock_purchase`, `operational`, `other` |
| `item_name` | wajib, string 1–255 |
| `amount` | wajib, integer, min 1, max 999999999999999 |

Petunjuk: lihat `REQUIREMENTS.md` FR-04.

### POST /transactions/expense

Simpan: `type = category = <pilihan>`, `cost_price = selling_price = null`. Redirect ke `/transactions?month=<bulan tanggal>` dengan flash sukses/peringatan saldo negatif seperti di atas.

### GET /transactions/{id}/edit

- Menampilkan form edit sesuai `type` transaksi.
- `type`/`category` ditampilkan sebagai teks read-only (tidak dapat diubah).
- Input penjualan mengikuti aturan form penjualan; pengeluaran mengikuti aturan form pengeluaran (tanpa `category`).

### PUT /transactions/{id}/sale

Aturan sama dengan POST penjualan (kecuali `type` tetap `sale`). `category` diabaikan walau dikirim. Redirect `/transactions?month=<bulan baru tanggal>` + flash.

### PUT /transactions/{id}/expense

Aturan sama dengan POST pengeluaran untuk `date`, `item_name`, `amount`; `category` tidak dapat diubah. Redirect `/transactions?month=<bulan baru tanggal>` + flash. Bila saldo pada tanggal baru negatif -> flash warning.

### DELETE /transactions/{id}

Hapus permanen. Redirect `/transactions?month=<bulan tanggal transaksi>` + flash sukses. Bila `cashBalanceAsOfToday() < 0` -> flash warning saldo negatif.

Transaksi yang tidak ditemukan -> 404.

## 4. Ekspor CSV

### GET /export/csv?month=YYYY-MM

- Default bulan berjalan; format tidak valid -> 422 atau pakai default (implementasi: validasi, 422).
- Respons: `200`, `Content-Type: text/csv; charset=UTF-8`, `Content-Disposition: attachment; filename="biztrack-transaksi-YYYY-MM.csv"`.
- Encoding UTF-8 **dengan BOM** (`\xEF\xBB\xBF`).
- Header kolom:

```text
Tanggal,Jenis,Kategori,Nama Item,Harga Beli,Harga Jual,Nominal Masuk,Nominal Keluar,Profit
```

- Baris data, urut `date ASC, id ASC`:

| Jenis | Tanggal | Jenis | Kategori | Nama Item | Harga Beli | Harga Jual | Nominal Masuk | Nominal Keluar | Profit |
|---|---|---|---|---|---|---|---|---|---|
| sale | `Y-m-d` | `Penjualan` | `Penjualan` | item | cost_price | selling_price | selling_price | kosong | selling_price − cost_price |
| stock_purchase | `Y-m-d` | `Beli stok barang` | `Beli stok barang` | item | kosong | kosong | kosong | amount | kosong |
| operational | `Y-m-d` | `Operasional` | `Operasional` | item | kosong | kosong | kosong | amount | kosong |
| other | `Y-m-d` | `Lain-lain` | `Lain-lain` | item | kosong | kosong | kosong | amount | kosong |

- Angka tanpa pemisah ribuan; profit negatif ditulis dengan tanda minus (mis. `-2000`).
- Nilai yang mengandung koma, kutip, atau baris baru di-escape sesuai standar CSV (diapit `"` dan (utip ganda digandakan).
- Bulan kosong: hanya baris header.

## 5. Kode Status

| Kondisi | Respons |
|---|---|
| Sukses simpan/ubah/hapus | 302 redirect + flash |
| Belum login mengakses halaman internal | 302 ke `/login` |
| Belum ada akun mengakses halaman internal | 302 ke `/setup` |
| Setup/login saat sudah login | 302 ke `/` |
| Gagal validasi | 302 kembali + error; 422 bila request JSON |
| Transaksi tidak ditemukan | 404 |
| Rate limit login / ekspor lewat batas bila ada | 429 |

## 6. Pesan Flash (Bahasa Indonesia)

- Sukses: "Transaksi berhasil disimpan.", "Transaksi berhasil diperbarui.", "Transaksi berhasil dihapus.", "Akun berhasil dibuat.", "Berhasil logout."
- Peringatan saldo negatif: "Saldo kas per {tanggal} menjadi negatif ({rupiah}). Transaksi tetap disimpan."
- Peringatan setelah hapus: "Saldo kas saat ini menjadi negatif ({rupiah})."
