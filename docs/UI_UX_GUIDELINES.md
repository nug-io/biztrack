# UI_UX_GUIDELINES.md — Panduan Tampilan dan Interaksi BizTrack

## 1. Prinsip

- **Sederhana dan cepat**: satu pengguna, fokus pada input transaksi dan ringkasan bulanan.
- **Mobile-first**: nyaman di layar HP (mulai 360 px), tetap rapi di laptop.
- **Bahasa Indonesia sehari-hari**, tanpa istilah teknis di UI.
- **Jujur pada angka**: tidak menyembunyikan saldo negatif, selalu memberi peringatan.
- **Tanpa CDN/internet**: seluruh aset lokal (`public/css/app.css`, `public/js/app.js`).

## 2. Identitas Visual

- Nama aplikasi: **BizTrack** (di header/brand dan (op laporan).
- Warna primer: biru tua `#1F3A5F`; aksen `#2E6F9E`.
- Latar: `#F5F7FA`; kartu putih `#FFFFFF`; teks utama `#1F2937`; teks sekunder `#6B7280`.
- Warna semantik: sukses/hijau `#15803D`, peringatan/merah `#B91C1C`, latar peringatan `#FEE2E2`.
- Font sistem: `-apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif`.
- Sudut membulat 8 px; bayangan ringan; spasi konsisten (8/12/16/24 px).

## 3. Tata Letak

### 3.1 Halaman Login dan Setup (`layouts/auth.blade.php`)

- Kartu tunggal di tengah layar; judul "BizTrack".
- **Setup** (hanya saat belum ada akun): judul "Setup Akun Pertama", field Username, Password, Konfirmasi Password, tombol "Buat Akun". Catatan: "Akun ini hanya dapat dibuat sekali."
- **Login**: judul "Masuk", field Username, Password, tombol "Masuk".
- Di mobile, kartu memenuhi lebar layar dengan padding 16 px.

### 3.2 Halaman Internal (`layouts/app.blade.php`)

- **Header atas**: nama aplikasi + menu ringkas (Ringkasan, Riwayat, tombol "Keluar"). Di HP, menu ditampilkan sebagai baris navigasi di bawah header (tanpa sidebar/admin template).
- **Konten utama**: lebar maksimal 720 px di tengah untuk desktop; penuh di HP.
- **Flash message** di bawah header:
  - sukses: kotak hijau muda;
  - peringatan: kotak merah muda dengan ikon/teks tebal "Peringatan".
- Navigasi aktif ditandai warna aksen/tebal.

## 4. Halaman Ringkasan (`GET /`)

- Pemilih bulan `input type="month"` dengan tombol "Tampilkan" (atau auto-submit), default bulan berjalan. Format tampil `Desember 2026`.
- Lima kartu ringkasan:
  1. **Total Masuk** — hijau
  2. **Total Keluar** — merah
  3. **Profit** — biru (bisa negatif, tampil `-Rp...`)
  4. **Saldo Kas** — netral; merah + label "Saldo kas negatif" bila < 0
  5. **Jumlah Transaksi** — netral
- Di HP kartu tersusun 1 kolom atau 2 kolom (grid otomatis); di laptop 3 kolom.
- Satu kartu ringkasan memuat: label (teks (ecil abu-abu), nilai (angka besar tebal), keterangan singkat.
- Catatan kecil di bawah: "Profit = laba penjualan − pengeluaran Operasional dan Lain-lain. Beli stok tidak mengurangi profit."
- Tombol aksi: **Catat Penjualan** (primer), **Catat Pengeluaran** (sekunder), **Ekspor CSV** (tautan (e `/export/csv?month=...`), **Lihat Riwayat**.
- Tidak ada daftar transaksi dan tidak ada grafik.

## 5. Halaman Riwayat (`GET /transactions`)

- Pemilih bulan di atas.
- Tabel di laptop; di HP berubah menjadi daftar kartu per transaksi agar tidak scroll horizontal.
- Setiap item menampilkan:
  - Tanggal (`d/m/Y`)
  - Label kategori berwarna (Penjualan hijau; Beli stok oranye; Operasional biru muda; Lain-lain abu-abu)
  - Nama barang/item
  - Nilai:
    - Penjualan: `Jual Rp...`, `Modal Rp...`, `Profit Rp...` (profit negatif merah)
    - Pengeluaran: `Keluar Rp...`
  - Tombol **Edit** dan **Hapus** (merah).
- Tombol **Catat Penjualan / Catat Pengeluaran** di atas daftar.
- Kondisi kosong: "Belum ada transaksi pada bulan ini." + tombol catat.
- Hapus memakai dialog konfirmasi: "Hapus transaksi ini? Laporan akan berubah dan tidak dapat dibatalkan." Tombol "Batal" dan "Hapus" (merah).

## 6. Form Transaksi

### 6.1 Form Penjualan

- Field:
  - Tanggal (date, default hari ini, `max` hari ini)
  - Nama Barang
  - Harga Beli (input angka, `min=0`)
  - Harga Jual (input angka, `min=1`)
- Petunjuk di bawah Harga Beli: "Isi sama dengan harga jual bila harga beli tidak diketahui atau tidak ingin mencatat modal."
- Field disusun satu kolom di HP, dua kolom di laptop.
- Tombol **Simpan** dan **Batal** (kembali (e riwayat).
- Setelah simpan: redirect ke riwayat bulan tanggal transaksi + flash.

### 6.2 Form Pengeluaran

- Field: Tanggal, Kategori (select: Beli stok barang / Operasional / Lain-lain), Nama Item/Keterangan, Nominal.
- Petunjuk saat kategori "Beli stok barang": "Catat saat membayar supplier. Jangan catat stok yang sudah dimiliki sebelum BizTrack dipakai."
- Tombol **Simpan** dan **Batal**.

### 6.3 Form Edit

- Judul: "Edit Penjualan" atau "Edit Pengeluaran".
- Jenis/kategori tampil sebagai teks statis (tidak dapat diubah).
- Aturan validasi dan peringatan sama dengan form tambah.

### 6.4 Validasi dan Error

- Pesan error tampil di bawah field terkait, warna merah.
- Format pesan:
  - "Tanggal wajib diisi."
  - "Tanggal tidak boleh melewati hari ini."
  - "Nama barang wajib diisi."
  - "Harga beli wajib diisi."
  - "Harga beli harus berupa angka bulat minimal 0."
  - "Harga jual wajib diisi."
  - "Harga jual harus berupa angka bulat minimal 1."
  - "Kategori wajib dipilih."
  - "Nama item wajib diisi."
  - "Nominal wajib diisi."
  - "Nominal harus berupa angka bulat minimal 1."
  - "Username wajib diisi."
  - "Username 3–50 karakter dan hanya boleh berisi huruf, angka, titik, garis bawah, atau strip."
  - "Username sudah digunakan."
  - "Password wajib diisi."
  - "Password minimal 8 karakter."
  - "Konfirmasi password tidak sama."
  - "Username atau password salah."

## 7. Format Angka

- Uang: `Rp3.500`, `Rp0`, `-Rp500`, `Rp15.000.000`.
- Input angka: hanya digit (tanpa titik/koma), `inputmode="numeric"`.
- Tanggal tampil: `d/m/Y` (mis. `20/12/2026`); nama bulan Indonesia di judul laporan (mis. `Desember 2026`).
- Profit negatif selalu diawali `-`, warna merah.

## 8. Peringatan Saldo Negatif

- Flash warning setelah simpan/edit/hapus (lihat `API_CONTRACT.md`).
- Di halaman ringkasan: kartu Saldo Kas merah + teks "Saldo kas negatif".
- Di halaman riwayat: bila saldo akhir bulan terpilih negatif, tampilkan banner di atas daftar: "Saldo kas per 31/12/2026 negatif (-Rp...)."
- Aplikasi **tidak menolak** transaksi yang membuat saldo negatif.

## 9. Aksesibilitas

- Semua input punya `<label for>`.
- Kontras teks cukup; jangan mengandalkan warna saja (sertakan teks/label peringatan).
- Tombol hapus memakai teks "Hapus", bukan hanya ikon.
- Fokus keyboard terlihat.

## 10. JavaScript Minimal

- `public/js/app.js` hanya untuk: konfirmasi hapus (`confirm` atau dialog sederhana) dan petunjuk dinamis kategori Beli stok (opsional). Tidak ada framework JS.
