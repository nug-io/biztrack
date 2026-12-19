# REQUIREMENTS.md — Daftar Kebutuhan BizTrack

Semua kebutuhan di bawah adalah lingkup MVP dan wajib diimplementasikan, kecuali ditandai lain.

## 1. Kebutuhan Fungsional

### FR-01 — Setup Akun Pertama

- Saat aplikasi pertama kali dijalankan dan belum ada pengguna, pengguna diarahkan ke halaman setup.
- Pengguna membuat akun dengan username dan password.
- Aturan input: username 3–50 karakter (`A-Z`, `a-z`, `0-9`, titik, garis bawah, strip), unik; password minimal 8 karakter dan dikonfirmasi.
- Hanya boleh ada satu akun. Setelah akun dibuat, halaman setup tidak dapat digunakan lagi untuk membuat akun baru.
- Setelah setup berhasil, pengguna langsung login dan diarahkan ke halaman ringkasan.

**Kriteria penerimaan:** akun tersimpan dengan password ter-hash; permintaan ke `/setup` setelah akun ada dialihkan; tidak ada rute registrasi publik.

### FR-02 — Login dan Logout

- Pengguna login dengan username dan password.
- Login gagal menampilkan pesan "Username atau password salah." dan mempertahankan username yang diisi.
- Percobaan login dibatasi (5 (ali per menit per username + IP). Melebihi batas menampilkan pesan untuk mencoba lagi nanti.
- Logout menghapus sesi dan mengarahkan ke halaman login.
- Halaman selain login dan setup wajib memerlukan autentikasi.

**Kriteria penerimaan:** sesi bertahan setelah login; akses langsung ke halaman internal tanpa login dialihkan ke `/login`; setelah logout halaman internal tidak dapat dibuka.

### FR-03 — Catat Penjualan

- Form berisi: tanggal (default hari ini, maksimal hari ini), nama barang (wajib, maks. 255 (arakter), harga beli (wajib, bilangan bulat ≥ 0), harga jual (wajib, bilangan bulat ≥ 1).
- Petunjuk di form: "Isi harga beli sama dengan harga jual bila harga beli tidak diketahui atau tidak ingin mencatat modal."
- Saat disimpan: transaksi berkategori `sale`; `amount` kosong; kas bertambah sebesar harga jual; tidak ada transaksi uang keluar otomatis.
- Setelah simpan, pengguna diarahkan ke riwayat bulan tanggal transaksi atau ringkasan dengan pesan sukses. Bila saldo kas pada tanggal transaksi negatif, tampilkan juga peringatan.

**Kriteria penerimaan:** data tersimpan lengkap; total masuk dan profit bulanan berubah sesuai aturan; harga jual di bawah harga beli diperbolehkan dan menghasilkan profit negatif.

### FR-04 — Catat Pengeluaran

- Form berisi: tanggal (default hari ini, maksimal hari ini), kategori (pilihan: Beli stok barang, Operasional, Lain-lain), nama item/keterangan (wajib, maks. 255 (arakter), nominal (wajib, bilangan bulat ≥ 1).
- Petunjuk khusus Beli stok barang: "Catat saat membayar supplier. Jangan catat stok yang sudah dimiliki sebelum BizTrack dipakai."
- Saat disimpan: kategori sesuai pilihan (`stock_purchase`, `operational`, atau `other`); `cost_price` dan `selling_price` kosong; kas berkurang sebesar nominal.

**Kriteria penerimaan:** ketiga kategori tersimpan benar; Beli stok tidak mengurangi profit; Operasional dan Lain-lain mengurangi profit; peringatan saldo negatif muncul bila berlaku.

### FR-05 — Riwayat Transaksi per Bulan

- Halaman riwayat menampilkan transaksi pada bulan yang dipilih (default bulan berjalan), diurutkan dari tanggal terbaru lalu id terbaru.
- Pemilih bulan memakai format `YYYY-MM`; bulan dapat diganti.
- Setiap baris menampilkan tanggal, kategori, nama item/keterangan, rincian nilai, dan aksi Edit/Hapus.
  - Penjualan: harga beli, harga jual, profit transaksi.
  - Pengeluaran: nominal keluar.
- Bila bulan kosong, tampilkan pesan kosong dan tombol untuk mencatat penjualan/pengeluaran.
- Tidak ada fitur pencarian atau filter kategori di MVP.
- Tidak ada pagination di MVP (perkiraan ±100 transaksi/bulan).

**Kriteria penerimaan:** hanya transaksi dalam bulan terpilih yang tampil; transaksi di luar bulan tidak ikut; urutan benar.

### FR-06 — Edit Transaksi

- Transaksi dapat diedit dari halaman riwayat.
- Kategori/tipe transaksi **tidak dapat diubah** saat edit; hanya nilai dan tanggal yang dapat diubah sesuai jenis transaksi.
- Validasi edit sama dengan validasi saat membuat transaksi.
- Laporan dan saldo langsung mencerminkan nilai baru setelah simpan.

**Kriteria penerimaan:** perubahan tersimpan; kolom yang tidak relevan tetap kosong; percobaan mengubah jenis transaksi tidak mengubah kategori.

### FR-07 — Hapus Transaksi

- Transaksi dapat dihapus dengan konfirmasi ("Hapus transaksi ini? Laporan akan berubah dan tidak dapat dibatalkan.").
- Penghapusan bersifat permanen (hard delete). Tidak ada fitur pemulihan di aplikasi.
- Laporan dan saldo langsung berubah setelah penghapusan.

**Kriteria penerimaan:** transaksi hilang dari daftar dan seluruh perhitungan.

### FR-08 — Ringkasan Bulanan

- Halaman ringkasan menampilkan lima angka untuk bulan terpilih:
  1. **Total masuk** — jumlah harga jual seluruh penjualan bulan itu.
  2. **Total keluar** — jumlah nominal seluruh pengeluaran bulan itu (Beli stok + Operasional + Lain-lain).
  3. **Profit** — laba kotor penjualan bulan itu dikurangi pengeluaran Operasional dan Lain-lain bulan itu.
  4. **Saldo kas** — total seluruh uang masuk dikurangi total seluruh uang keluar sampai akhir bulan terpilih (kumulatif).
  5. **Jumlah transaksi** — banyaknya seluruh transaksi (penjualan dan pengeluaran) pada bulan itu.
- Pemilih bulan default bulan berjalan; hanya ringkasan, tanpa daftar transaksi dan tanpa perbandingan periode.
- Tampilkan catatan rumus: profit tidak dikurangi Beli stok.
- Bila saldo kas negatif, tampilkan dengan warna merah/peringatan.

**Kriteria penerimaan:** angka sama dengan hasil perhitungan `KeuanganService`; data bulan lain tidak memengaruhi total masuk, total keluar, profit, jumlah transaksi, tetapi memengaruhi saldo kas kumulatif.

### FR-09 — Peringatan Saldo Negatif

- Saldo negatif tidak memblokir penyimpanan, edit, atau hapus.
- Setelah membuat/mengedit transaksi, aplikasi menghitung saldo kas pada tanggal transaksi; bila negatif, tampilkan pesan peringatan yang menjelaskan transaksi tetap disimpan.
- Setelah menghapus transaksi, aplikasi menghitung saldo kas sampai hari ini; bila negatif, tampilkan peringatan.
- Di ringkasan dan riwayat, saldo akhir bulan yang negatif ditampilkan merah dengan label peringatan.

**Kriteria penerimaan:** transaksi yang membuat saldo negatif tetap tersimpan; peringatan muncul; tidak ada pemblokiran.

### FR-10 — Ekspor CSV per Bulan

- Tombol ekspor tersedia di halaman ringkasan/riwayat dan mengekspor transaksi satu bulan terpilih.
- Nama file: `biztrack-transaksi-YYYY-MM.csv`.
- Format: CSV UTF-8 dengan BOM, pemisah koma, satu baris header.
- Kolom: `Tanggal, Jenis, Kategori, Nama Item, Harga Beli, Harga Jual, Nominal Masuk, Nominal Keluar, Profit`.
- Angka tanpa titik/format mata uang; kolom yang tidak berlaku dikosongkan. Detail nilai di `API_CONTRACT.md`.
- Urutan baris: tanggal naik, lalu id naik.
- Bulan kosong tetap menghasilkan file berisi header.

**Kriteria penerimaan:** file dapat dibuka di Excel; isi dan urutan sesuai `API_CONTRACT.md`; hanya transaksi bulan terpilih.

### FR-11 — Backup dan Restore Manual

- Aplikasi tidak menyediakan tombol backup/restore di MVP.
- Backup dan restore dilakukan manual melalui MySQL (dump/import) sesuai panduan di `TECHNICAL_SPECIFICATION.md`.
- Pengguna bertanggung jawab menjalankan backup berkala.

**Kriteria penerimaan:** panduan backup dan restore tersedia di dokumentasi teknis dan dapat dijalankan pengguna.

## 2. Kebutuhan Non-Fungsional

| Kode | Kebutuhan |
|---|---|
| NFR-01 | **Kinerja:** halaman ringkasan dan riwayat tampil < 2 detik di jaringan lokal untuk ~3.600 transaksi. |
| NFR-02 | **Kompatibilitas:** berjalan di browser modern desktop (Chrome/Edge) dan HP (Chrome Android/Safari iOS). |
| NFR-03 | **Responsif:** nyaman dipakai di layar mulai lebar 360 px. |
| NFR-04 | **Keamanan:** autentikasi session, CSRF, password ter-hash, rate limit login, akses hanya jaringan lokal. |
| NFR-05 | **Ketepatan data:** perhitungan uang memakai integer rupiah; hasil laporan selalu dapat dihitung ulang dari transaksi. |
| NFR-06 | **Ketersediaan:** tidak bergantung pada internet/CDN; semua aset aplikasi lokal. |
| NFR-07 | **Kemudahan perawatan:** struktur Laravel standar, satu service perhitungan, tanpa package tambahan. |
| NFR-08 | **Keterbacaan:** teks UI dan pesan berbahasa Indonesia; angka diformat `Rp3.500`. |
| NFR-09 | **Kapasitas data:** mendukung ±100 transaksi/bulan dan riwayat 3 tahun (~3.600 transaksi) tanpa fitur arsip otomatis. |
| NFR-10 | **Privasi:** data hanya di database lokal laptop; tidak dikirim ke layanan pihak ketiga. |

## 3. Di Luar Ruang Lingkup

- Stok/persediaan, utang/piutang, fee marketplace/ongkir terpisah, kategori custom.
- Lupa password / reset password mandiri.
- Multi-user, registrasi publik, role dan permission.
- Laporan harian/mingguan/tahunan, perbandingan periode, grafik.
- Daftar transaksi di halaman ringkasan.
- Backup otomatis, ekspor Excel `.xlsx`, sinkronisasi cloud.
- Integrasi marketplace, aplikasi mobile native, API publik.
