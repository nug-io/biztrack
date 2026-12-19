# BUSINESS_RULES.md — Aturan Bisnis BizTrack

Semua nominal dalam rupiah bulat (integer tanpa desimal). Bulan laporan memakai tanggal transaksi (zona waktu `Asia/Jakarta`). Semua perhitungan dijalankan oleh `App\Services\KeuanganService`.

## 1. Jenis Transaksi dan Kategori

| Jenis (`type`) | Kategori (`category`) | Label UI | Arah Kas | Pengaruh Profit |
|---|---|---|---|---|
| `sale` | `sale` | Penjualan | Masuk sebesar `selling_price` | Laba kotor = `selling_price − cost_price` |
| `stock_purchase` | `stock_purchase` | Beli stok barang | Keluar sebesar `amount` | Tidak berpengaruh |
| `operational` | `operational` | Operasional | Keluar sebesar `amount` | Mengurangi profit |
| `other` | `other` | Lain-lain | Keluar sebesar `amount` | Mengurangi profit |

- Kategori bersifat tetap; pengguna tidak dapat menambah, mengurangi, atau mengganti nama kategori.
- Saat membuat transaksi, `type` dan `category` selalu sama.
- Saat edit, `type`/`category` tidak dapat diubah.

## 2. Aturan Penjualan

- **BR-01** Uang masuk hanya berasal dari transaksi `sale`, sebesar `selling_price`.
- **BR-02** Satu transaksi penjualan mewakili satu jenis barang.
- **BR-03** Profit per penjualan = `selling_price − cost_price`. Nilai negatif (rugi) diperbolehkan.
- **BR-04** Bila harga beli tidak diketahui, pengguna mengisi `cost_price = selling_price`, sehingga profit transaksi = 0. Harga beli tidak boleh kosong.
- **BR-05** Penjualan **tidak pernah otomatis** membuat catatan uang keluar sebesar `cost_price`.
- **BR-06** Uang keluar hanya ada bila pengguna mencatat transaksi pengeluaran.
- **BR-07** Barang pribadi atau stok yang sudah dimiliki sebelum aplikasi dipakai **tidak dicatat** sebagai beli stok. Contoh: PS5 pribadi dengan harga beli Rp10.000.000 dijual Rp15.000.000 tanpa transaksi beli stok → uang masuk Rp15.000.000, profit Rp5.000.000, tidak ada −Rp10.000.000.

## 3. Aturan Pengeluaran

- **BR-08** `stock_purchase` dicatat saat pengguna membayar supplier, berisi satu nama item + total nominal. Rincian jumlah × harga satuan tidak diminta.
- **BR-09** `stock_purchase` mengurangi saldo kas, tetapi **tidak mengurangi profit bulanan**.
- **BR-10** `operational` dan `other` mengurangi saldo kas dan **mengurangi profit bulanan**.
- **BR-11** Fee marketplace tidak dicatat terpisah karena uang masuk sudah diterima net.
- **BR-12** Ongkir ditanggung pembeli, sehingga tidak dicatat sebagai pengeluaran.

## 4. Aturan Saldo Kas

- **BR-13** Saldo kas awal = Rp0; tidak ada fitur saldo awal.
- **BR-14** Saldo kas per tanggal T = total uang masuk seluruh transaksi dengan tanggal ≤ T − total uang keluar seluruh transaksi dengan tanggal ≤ T.
- **BR-15** Saldo kas akhir bulan M = saldo kas pada tanggal terakhir bulan M (kumulatif sejak transaksi paling awal).
- **BR-16** Saldo negatif diizinkan dan tidak memblokir transaksi. Aplikasi wajib menampilkan peringatan:
  - Setelah simpan/edit: bila saldo kas pada tanggal transaksi yang disimpan/diedit < 0.
  - Setelah hapus: bila saldo kas sampai hari ini < 0.
  - Di ringkasan/riwayat: saldo akhir bulan < 0 ditampilkan merah dengan label "Saldo kas negatif".
- **BR-17** Saldo kas tidak disimpan di database; selalu dihitung dari transaksi.

## 5. Aturan Ringkasan Bulanan

Untuk bulan M (format `YYYY-MM`) dan rentang tanggal `[awal M, akhir M]`:

| Angka | Rumus |
|---|---|
| Total masuk | `SUM(selling_price)` transaksi `sale` dengan tanggal di M |
| Total keluar | `SUM(amount)` transaksi `stock_purchase`, `operational`, `other` dengan tanggal di M |
| Profit | `SUM(selling_price - cost_price)` transaksi `sale` di M − `SUM(amount)` transaksi `operational` dan `other` di M |
| Saldo kas | Total masuk seluruh transaksi dengan tanggal ≤ akhir M − total keluar seluruh transaksi dengan tanggal ≤ akhir M |
| Jumlah transaksi | `COUNT(*)` seluruh transaksi dengan tanggal di M |

- **BR-18** Profit bulanan memakai definisi **P2**: laba kotor penjualan − Operasional − Lain-lain.
- **BR-19** Total masuk − total keluar tidak harus sama dengan profit. Selisih berasal dari pembelian stok yang belum terjual atau penjualan stok lama.
- **BR-20** Bila tidak ada transaksi pada bulan M: total masuk, total keluar, profit, jumlah transaksi = 0. Saldo kas tetap saldo kumulatif sampai akhir M.
- **BR-21** Laporan hanya bulanan, satu periode, tanpa perbandingan periode dan tanpa rincian per kategori.

## 6. Aturan Tanggal dan Waktu

- **BR-22** Tanggal transaksi wajib; tidak boleh tanggal masa depan (lebih besar dari tanggal hari ini).
- **BR-23** Tanggal mundur (backdate) diperbolehkan.
- **BR-24** Transaksi masuk bulan laporan sesuai tanggal transaksinya, bukan tanggal input.
- **BR-25** Zona waktu perhitungan "hari ini" adalah `Asia/Jakarta`.

## 7. Aturan Edit dan Hapus

- **BR-26** Transaksi boleh diedit (tanggal dan nilai) dan dihapus (hard delete) oleh pengguna yang login.
- **BR-27** Jenis/kategori tidak dapat diubah saat edit.
- **BR-28** Tidak ada jejak audit; laporan lama ikut berubah bila transaksi lama diedit/dihapus.
- **BR-29** Edit dan hapus tidak memerlukan PIN/konfirmasi password; hapus memerlukan dialog konfirmasi.

## 8. Aturan Ekspor CSV

- **BR-30** Ekspor hanya untuk satu bulan terpilih, tanpa filter tambahan.
- **BR-31** Nilai uang ditulis sebagai angka bulat tanpa pemisah ribuan dan tanpa simbol mata uang.
- **BR-32** Format dan kolom mengikuti `API_CONTRACT.md` bagian Ekspor CSV.

## 9. Aturan Akun dan Akses

- **BR-33** Hanya ada satu akun pengguna.
- **BR-34** Akun pertama dibuat melalui halaman setup saat belum ada pengguna; setelah itu setup tertutup.
- **BR-35** Tidak ada registrasi publik, tidak ada multi-user, tidak ada lupa password mandiri.
- **BR-36** Semua halaman selain login/setup memerlukan login.
- **BR-37** Login dibatasi 5 percobaan gagal per menit per kombinasi username + IP.

## 10. Contoh Uji Perhitungan

Data:

| Tanggal | Jenis | Nama | Harga beli | Harga jual | Nominal | Kas | Profit |
|---|---|---|---|---|---|---|---|
| 2026-11-20 | sale | Kaos | 10.000 | 15.000 | — | +15.000 | +5.000 |
| 2026-12-01 | stock_purchase | Stok kaos | — | — | 20.000 | −20.000 | 0 |
| 2026-12-02 | sale | Kaos | 10.000 | 12.000 | — | +12.000 | +2.000 |
| 2026-12-03 | operational | Kemasan | — | — | 3.000 | −3.000 | −3.000 |
| 2026-12-04 | sale | PS5 pribadi | 10.000.000 | 15.000.000 | — | +15.000.000 | +5.000.000 |

Hasil Desember 2026:

- Total masuk = Rp15.012.000
- Total keluar = Rp23.000
- Profit = Rp2.000 + Rp5.000.000 − Rp3.000 = Rp4.999.000
- Saldo kas akhir Desember = (Rp15.000 + Rp15.012.000) − (Rp20.000 + Rp3.000) = Rp15.004.000
- Jumlah transaksi = 4
