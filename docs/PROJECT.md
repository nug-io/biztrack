# PROJECT.md — BizTrack

## Ringkasan

**BizTrack** adalah aplikasi web pencatatan uang masuk dan uang keluar untuk usaha jualan online milik satu orang. Aplikasi mencatat setiap pesanan dan pengeluaran, lalu menampilkan ringkasan keuangan bulanan.

Aplikasi berjalan di laptop menggunakan Laragon (Laravel + MySQL). Laptop menjadi pusat data dan aplikasi dibuka dari laptop maupun HP melalui Wi-Fi rumah. Aplikasi tidak diakses lewat internet.

## Latar Belakang

Usaha jualan online memiliki banyak transaksi kecil setiap hari. Pemilik membutuhkan catatan yang:

- mencatat penjualan satu per satu, bukan hanya total harian;
- menunjukkan keuntungan sebenarnya per barang;
- memisahkan pembelian stok dari pengeluaran operasional;
- tetap sederhana dan tidak membutuhkan fitur stok yang merepotkan.

## Tujuan dan Indikator Keberhasilan

1. Semua penjualan dan pengeluaran tercatat dengan benar.
2. Pemilik dapat melihat ringkasan bulanan: total uang masuk, total uang keluar, profit, saldo kas, jumlah transaksi.
3. Profit bulanan mencerminkan laba penjualan dikurangi pengeluaran Operasional dan Lain-lain.
4. Saldo kas selalu dapat dihitung ulang dari riwayat transaksi dan tidak bergantung pada angka yang disimpan manual.
5. Aplikasi dapat dibuka dari HP lewat Wi-Fi rumah tanpa internet.
6. Data dapat diekspor ke CSV per bulan dan dibackup manual lewat MySQL.

## Pengguna

- **Pemilik usaha (satu-satunya pengguna):** mencatat transaksi, mengedit/menghapus kesalahan, melihat laporan, mengekspor CSV.
- Tidak ada pengguna lain, admin kedua, atau pembeli yang mengakses aplikasi.

## Istilah Penting

| Istilah | Arti |
|---|---|
| Penjualan | Transaksi uang masuk dari penjualan satu jenis barang. Kode: `sale`. |
| Beli stok barang | Pengeluaran untuk membeli stok setelah aplikasi dipakai. Kode: `stock_purchase`. |
| Operasional | Pengeluaran biaya usaha seperti kemasan, iklan, admin penarikan. Kode: `operational`. |
| Lain-lain | Pengeluaran lain di luar kategori di atas. Kode: `other`. |
| Harga beli | Modal barang pada transaksi penjualan. Hanya dipakai menghitung profit, bukan uang keluar. |
| Harga jual | Nilai uang masuk pada transaksi penjualan. |
| Profit bulanan | Laba kotor penjualan dikurangi Operasional dan Lain-lain (P2). Beli stok tidak mengurangi profit. |
| Saldo kas | Total seluruh uang masuk dikurangi total seluruh uang keluar, mulai dari 0. |

## Ruang Lingkup MVP

- Setup akun pertama (username + password), login, logout.
- Catat penjualan: tanggal, nama barang, harga beli, harga jual.
- Catat pengeluaran: tanggal, kategori, nama item/keterangan, nominal.
- Riwayat transaksi per bulan dengan edit dan hapus.
- Ringkasan bulanan: total masuk, total keluar, profit, saldo kas, jumlah transaksi.
- Peringatan bila saldo kas negatif.
- Ekspor CSV per bulan.
- Akses lokal dari laptop dan HP lewat Wi-Fi rumah.

## Di Luar Ruang Lingkup

- Stok/persediaan, utang/piutang, multi-user, kategori custom.
- Fee marketplace dan ongkir sebagai pencatatan terpisah (uang masuk sudah net; ongkir ditanggung pembeli).
- Grafik, perbandingan periode, laporan selain bulanan.
- Backup otomatis, ekspor Excel `.xlsx`, API publik, aplikasi mobile native.
- Akses lewat internet atau hosting.

## Konsep Keuangan Singkat

- **Penjualan** menambah kas sebesar harga jual dan laba kotor sebesar `harga jual − harga beli`.
- **Beli stok barang** mengurangi kas, tetapi tidak mengurangi profit karena modal sudah dihitung saat penjualan.
- **Operasional** dan **Lain-lain** mengurangi kas sekaligus mengurangi profit.
- Penjualan tidak pernah otomatis mencatat uang keluar sebesar harga beli.
- Stok yang sudah dimiliki sebelum aplikasi dipakai (termasuk barang pribadi seperti PS5 bekas) tidak dicatat sebagai beli stok.

## Contoh Perhitungan

Saldo awal Rp0:

1. 1 Des — Beli stok Rp3.000 → kas −Rp3.000, saldo −Rp3.000 (peringatan).
2. 2 Des — Jual barang harga jual Rp3.500, harga beli Rp3.000 → kas +Rp3.500, laba kotor Rp500, saldo Rp500.
3. 3 Des — Operasional Rp200 → kas −Rp200, saldo Rp300.

Ringkasan Desember: total masuk Rp3.500; total keluar Rp3.200; profit Rp300 (Rp500 − Rp200); saldo kas Rp300; jumlah transaksi 3.

Contoh barang pribadi: jual PS5 Rp15.000.000 dengan harga beli Rp10.000.000 tanpa mencatat beli stok → total masuk Rp15.000.000, profit Rp5.000.000, saldo kas Rp15.000.000.

## Lingkungan Penggunaan

- Server aplikasi dan database berjalan di laptop dengan Laragon.
- Database MySQL, nama database `biztrack`.
- HP mengakses lewat browser pada jaringan Wi-Fi yang sama, menggunakan alamat IP lokal laptop.
- Laptop harus menyala saat aplikasi digunakan dari HP.

## Batasan dan Asumsi yang Disepakati

- Satu pengguna; tidak ada fitur lupa password di MVP (pemulihan dilakukan manual di luar aplikasi).
- Saldo kas boleh negatif sementara, tetapi aplikasi memberi peringatan.
- Transaksi dapat diedit dan dihapus; laporan berubah langsung tanpa jejak audit.
- Tanggal mundur boleh; tanggal masa depan ditolak.
- Backup dan restore dilakukan manual lewat MySQL; aplikasi tidak menyimpan backup otomatis.
- Nama usaha dikosongkan; kop laporan memakai nama aplikasi **BizTrack**.

## Dokumen Terkait

`AGENTS.md`, `REQUIREMENTS.md`, `BUSINESS_RULES.md`, `TECHNICAL_SPECIFICATION.md`, `DATABASE_DESIGN.md`, `API_CONTRACT.md`, `UI_UX_GUIDELINES.md`, `TASKS.md`, `DECISIONS.md`, `SESSION.md`.
