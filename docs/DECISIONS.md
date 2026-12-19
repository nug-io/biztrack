# DECISIONS.md — Catatan Keputusan BizTrack

Format: ID — keputusan — alasan — status. Status: `disetujui pengguna`, `default teknis`, `perlu ditinjau`.

## Keputusan Produk (Disetujui Pengguna)

| ID | Keputusan | Alasan | Status |
|---|---|---|---|
| D-01 | Aplikasi untuk **satu pengguna** (pemilik usaha). | Tidak ada kebutuhan multi-user. | disetujui |
| D-02 | Penjualan dicatat **satu per satu**, satu jenis barang per transaksi. | Sesuai kebiasaan mencatat pesanan. | disetujui |
| D-03 | Uang masuk penjualan = **harga jual penuh**; harga beli hanya untuk menghitung profit. | Contoh HP bekas: jual 3jt, kas +3jt. | disetujui |
| D-04 | Profit per transaksi = **harga jual − harga beli**. | Kebutuhan profit per barang. | disetujui |
| D-05 | Harga beli tidak diketahui -> **isi sama dengan harga jual** (profit 0). | Pengguna tidak ingin mencatat modal detail. | disetujui |
| D-06 | Penjualan **tidak pernah otomatis** mencatat uang keluar sebesar harga beli. | Menghindari hitung ganda dan salah paham kas. | disetujui |
| D-07 | Barang pribadi / stok lama **tidak dicatat** sebagai beli stok. | Contoh PS5 pribadi: tidak ada −10jt. | disetujui |
| D-08 | Beli stok dicatat **saat membayar supplier**, satu item + total nominal. | Arus kas akurat tanpa fitur stok. | disetujui |
| D-09 | Kategori tetap: Penjualan; Beli stok barang; Operasional; Lain-lain. | Permintaan "simple". | disetujui |
| D-10 | Fee marketplace **tidak dicatat** (uang masuk net); ongkir ditanggung pembeli. | Menghindari input ganda. | disetujui |
| D-11 | Laporan **bulanan saja**, satu periode, tanpa perbandingan dan tanpa rincian kategori. | Kebutuhan utama pemantauan bulanan. | disetujui |
| D-12 | Profit bulanan **P2**: laba kotor penjualan − Operasional − Lain-lain; Beli stok tidak mengurangi profit. | Mencerminkan keuntungan sebenarnya. | disetujui |
| D-13 | Saldo kas **kumulatif** sampai akhir bulan terpilih, mulai 0 tanpa saldo awal. | Konsisten dengan transaksi yang dicatat. | disetujui |
| D-14 | **Jumlah transaksi** = seluruh transaksi bulan itu (penjualan + pengeluaran). | Ringkasan aktivitas. | disetujui |
| D-15 | Transaksi **boleh diedit dan dihapus**; tanpa audit trail. | Praktis untuk pemakaian sendiri. | disetujui |
| D-16 | Tanggal mundur **boleh**; tanggal masa depan **ditolak**. | Mencegah salah input tanggal. | disetujui |
| D-17 | Saldo negatif **diizinkan** dengan peringatan, tidak diblokir. | Menghindari aplikasi menolak transaksi sah. | disetujui |
| D-18 | Ekspor **CSV per bulan**; backup/restore **manual MySQL**. | Pengguna mampu dump/import. | disetujui |
| D-19 | Akses dari laptop dan HP lewat **Wi-Fi rumah**; laptop pusat data. | Tanpa biaya hosting, satu data. | disetujui |
| D-20 | Login **username + password**; akun pertama lewat **halaman setup**. | Aplikasi bisa diakses perangkat lain di Wi-Fi. | disetujui |
| D-21 | Tidak ada **utang/piutang**, **stok**, **kategori custom**, **grafik**, **laporan lain**. | Menjaga MVP sederhana. | disetujui |
| D-22 | Nama aplikasi **BizTrack**; nama usaha kosong. | Identitas aplikasi. | disetujui |

## Keputusan Teknis (Default Teknis, Dapat Ditinjau)

| ID | Keputusan | Alasan | Status |
|---|---|---|---|
| D-23 | **Laravel + Blade + MySQL**, server-rendered, tanpa REST API JSON. | Paling sederhana untuk satu aplikasi lokal; sesuai pilihan pengguna. | disetujui pengguna |
| D-24 | **Tanpa npm/Node/AdminLTE/CDN**; CSS/JS lokal. | Menghindari build tool dan ketergantungan internet. | default teknis |
| D-25 | Satu tabel `transactions` untuk semua jenis transaksi; kategori sebagai enum. | Query laporan sederhana, tanpa tabel kategori. | default teknis |
| D-26 | Total/saldo/profit **tidak disimpan**; dihitung dari transaksi. | Mencegah data tidak konsisten. | default teknis |
| D-27 | Perhitungan dipusatkan di `App\Services\KeuanganService`. | Satu sumber kebenaran. | default teknis |
| D-28 | `users` memakai `username` unik, kolom `email` dihapus. | Login memakai username. | default teknis |
| D-29 | Test memakai SQLite in-memory, bukan database kerja. | Melindungi data pengguna. | default teknis |
| D-30 | Tanggal transaksi `DATE`, zona waktu `Asia/Jakarta`. | Kesederhanaan dan konsistensi. | default teknis |
| D-31 | Aset tampilan sederhana buatan sendiri (bukan admin template). | Kebutuhan UI kecil; menghindari dependensi. | default teknis |
| D-32 | Semua dokumentasi dikelompokkan di folder **`docs/`**. | Permintaan pengguna agar rapi. | disetujui pengguna |

## Keputusan Proses Kerja (Disetujui Pengguna)

| ID | Keputusan | Alasan | Status |
|---|---|---|---|
| D-33 | Setiap task memakai alur: buat `issue.md` -> submit sebagai GitHub issue -> hapus `issue.md` -> branch -> implementasi -> commit -> push -> PR ke `main`. | Kebiasaan kerja pengguna. | disetujui pengguna |
| D-34 | AI tidak merge PR sendiri; menunggu review/merge pengguna. | Kontrol pengguna atas `main`. | disetujui pengguna |
| D-35 | Lokasi Laragon pengguna: `D:\dev\laragon` (PHP 8.4.2 & 8.2.28, MySQL 8.0.42, Composer 2.0.9). | Informasi langsung dari pengguna. | fakta |
| D-36 | `issue.md` lama (rencana AdminLTE) sudah dihapus pengguna. | Tidak relevan dengan BizTrack. | selesai |

## Keputusan yang Dibatalkan / Direvisi

| ID | Awalnya | Menjadi | Alasan |
|---|---|---|---|
| R-01 | Beli stok dicatat per item dengan jumlah × harga satuan. | Satu item + total nominal per transaksi. | Pengguna meminta sederhana (pertanyaan ke-17). |
| R-02 | Saldo negatif dianggap mustahil oleh pengguna. | Diizinkan dengan peringatan (opsi B). | Backdate dan edit/hapus dapat membuat saldo negatif. |
| R-03 | Beli stok mungkin tidak dicatat (opsi B lama). | Beli stok setelah aplikasi dipakai selalu dicatat saat membayar. | Agar kas akurat. |
| R-04 | Fitur stok/persediaan dipertimbangkan (opsi C). | Tidak ada fitur stok. | Pengguna memilih sederhana. |
| R-05 | 11 dokumen `.md` di akar repositori. | Dipindah ke `docs/`. | Permintaan pengguna agar rapi. |

## Keputusan Terbuka (Butuh Keputusan Pengguna Bila Diperlukan)

| ID | Pertanyaan | Dampak |
|---|---|---|
| O-01 | Apakah perlu tombol backup di dalam aplikasi nanti? | Saat ini manual; dapat ditambah di luar MVP. |
| O-02 | Apakah perlu fitur lupa password? | Saat ini pemulihan manual lewat database. |
| O-03 | Apakah branch `main` dijadikan default di GitHub dan repo awal di-commit langsung ke `main`? | Diperlukan agar alur PR bisa dimulai (repo remote masih kosong). |