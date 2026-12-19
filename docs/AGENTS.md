# AGENTS.md — Instruksi untuk AI Coding Agent BizTrack

Dokumen ini adalah instruksi utama bagi AI coding agent yang bekerja di repositori **BizTrack**. Ikuti bersama dokumen lain; jangan menebak kebutuhan di luar dokumen.

## 1. Wajib Dibaca Sebelum Bekerja

Semua dokumen proyek ada di folder `docs/`. Baca berurutan:

1. `docs/PROJECT.md` — tujuan, pengguna, ruang lingkup.
2. `docs/REQUIREMENTS.md` — daftar kebutuhan dan kriteria penerimaan.
3. `docs/BUSINESS_RULES.md` — aturan keuangan yang tidak boleh dilanggar.
4. `docs/TECHNICAL_SPECIFICATION.md` — teknologi, arsitektur, lingkungan Laragon, struktur.
5. `docs/DATABASE_DESIGN.md` — skema dan penyimpanan.
6. `docs/API_CONTRACT.md` — kontrak rute HTTP, input, validasi, respons.
7. `docs/UI_UX_GUIDELINES.md` — tampilan dan interaksi.
8. `docs/TASKS.md` — urutan pekerjaan dan status.
9. `docs/DECISIONS.md` — keputusan yang sudah diambil.
10. `docs/SESSION.md` — kondisi terakhir dan langkah selanjutnya.

Jika ada pertentangan, urutan acuan: keputusan pengguna terbaru yang tercatat di `docs/DECISIONS.md` → `docs/BUSINESS_RULES.md` → dokumen lain.

## 2. Status Proyek

- Tahap 1 (Interview): selesai.
- Tahap 2 (Analisis): disetujui pengguna 20 Desember 2026.
- Tahap 3 (Dokumentasi): selesai. **Kode aplikasi belum dibuat.**
- Mulai implementasi dari `docs/TASKS.md` T-01.

## 3. Alur Kerja Git dan GitHub Pengguna (WAJIB DIIKUTI)

Pengguna terbiasa dengan alur berikut untuk setiap pekerjaan. Ikuti urutan ini tanpa diminta ulang:

1. **Buat `issue.md`** di akar repositori berisi rencana pekerjaan (latar belakang, ruang lingkup, langkah, kriteria selesai).
2. **Submit `issue.md` sebagai GitHub issue baru** di `nug-io/biztrack`:
   `gh issue create --title "<judul>" --body-file issue.md` (jalankan dari akar repositori).
3. **Hapus `issue.md`** setelah issue berhasil dibuat.
4. **Buat branch** dari `main` (mis. `feature/t-01-scaffold`), lalu implementasikan issue di branch itu.
5. **Commit** perubahan di branch tersebut, lalu **push** ke origin.
6. **Buat Pull Request ke `main`** (`gh pr create --base main --head <branch>`), cantumkan `Closes #<nomor-issue>` di body PR.
7. Setelah PR dibuat, laporkan tautan PR kepada pengguna dan tunggu review/merge. Jangan merge sendiri.
8. Setelah PR di-merge, kembali ke langkah 1 untuk issue berikutnya.

Ketentuan tambahan:

- Jangan membuat commit langsung ke `main`; semua perubahan lewat branch + PR.
- Satu issue/PR untuk satu task `docs/TASKS.md` (boleh beberapa task kecil terkait dalam satu PR bila dijelaskan di issue).
- Pesan commit dan judul PR memakai bahasa Indonesia atau Inggris yang jelas, ringkas, dan merujuk task (mis. `T-01: scaffold Laravel`).
- Jangan menulis kredensial/token ke repositori, commit, issue, atau PR.

## 4. Batasan Lingkup (Tidak Boleh Ditambah Tanpa Persetujuan)

BizTrack adalah aplikasi web lokal untuk **satu pengguna** dengan fitur:

- Setup akun pertama, login username + password, logout.
- Catat penjualan (satu barang per transaksi: tanggal, nama barang, harga beli, harga jual).
- Catat pengeluaran (kategori tetap: Beli stok barang, Operasional, Lain-lain).
- Riwayat transaksi per bulan, edit, dan hapus.
- Ringkasan bulanan: total masuk, total keluar, profit, saldo kas, jumlah transaksi.
- Peringatan saldo kas negatif.
- Ekspor CSV per bulan.

**Dilarang menambahkan tanpa persetujuan pengguna:**

- Manajemen stok, persediaan, gudang, atau penghitung stok.
- Utang/piutang.
- Multi-user, registrasi publik, role/permission.
- Fee marketplace atau ongkir sebagai kolom/transaksi terpisah.
- Kategori custom.
- Grafik, perbandingan antar periode, atau daftar transaksi di halaman laporan.
- Backup otomatis, ekspor Excel `.xlsx`, API JSON publik, mobile native.
- Docker, queue, Redis, microservice, atau package tambahan yang tidak diperlukan.
- AdminLTE, Bootstrap CDN, atau build tool Node/npm (keputusan teknis default D-24 di `docs/DECISIONS.md`).

## 5. Aturan Keuangan yang Tidak Boleh Dilanggar

- Uang masuk hanya dari transaksi `sale`, sebesar `selling_price`.
- Penjualan **tidak pernah otomatis** mencatat uang keluar sebesar `cost_price`.
- Uang keluar hanya dari transaksi `stock_purchase`, `operational`, `other` sebesar `amount`.
- `stock_purchase` **tidak mengurangi profit bulanan**; modal sudah diperhitungkan lewat `cost_price` saat penjualan.
- `operational` dan `other` **mengurangi profit bulanan**.
- Profit bulanan = laba kotor penjualan − (`operational` + `other`). Lihat `docs/BUSINESS_RULES.md`.
- Saldo kas mulai dari 0 dan bersifat kumulatif sampai akhir bulan yang dipilih.
- Saldo negatif **diizinkan**, tidak diblokir, tetapi wajib diberi peringatan.
- Tanggal masa depan **ditolak**. Tanggal mundur (backdate) **diizinkan**.
- Semua perhitungan uang memakai bilangan bulat rupiah (tanpa desimal).
- Logika perhitungan wajib dipusatkan di satu service (`App\Services\KeuanganService`), bukan ditulis ulang di banyak tempat.

## 6. Standar Coding

- Bahasa pemrograman: PHP 8.4 (Laragon di `D:\dev\laragon`, tersedia PHP 8.4.2 dan 8.2.28) dengan Laravel versi stabil terbaru yang kompatibel dengan PHP terpilih. Kunci versi di `composer.lock` saat inisialisasi.
- Pola: Laravel + Blade + MySQL, server-rendered. Tidak ada REST API JSON untuk MVP.
- Controller tipis; validasi di Form Request; perhitungan di `KeuanganService`; query data di model/controller sesuai kesederhanaan.
- Nama kode (class, method, kolom, variabel) memakai bahasa Inggris; teks UI, pesan validasi, pesan flash, dan dokumentasi memakai bahasa Indonesia.
- Uang disimpan sebagai `BIGINT UNSIGNED` (rupiah bulat) dan ditampilkan sebagai `Rp3.500` (titik pemisah ribuan, tanpa desimal).
- Tanggal di database bertipe `DATE`; input HTML `type="date"`; tampilan konsisten `d/m/Y`. Zona waktu aplikasi `Asia/Jakarta`.
- Blade wajib memakai escaping `{{ }}` untuk data pengguna; `{!! !!}` hanya untuk konten statis yang disusun sendiri.
- Semua form wajib memiliki `@csrf`; method `PUT/PATCH/DELETE` memakai `@method`.
- Aset lokal di `public/css/app.css` dan `public/js/app.js`; tanpa CDN dan tanpa npm.
- Tambahkan komentar kode hanya jika diminta atau benar-benar diperlukan untuk logika rumit.
- Jangan menambahkan package Composer di luar kebutuhan default Laravel tanpa persetujuan.
- Pertahankan gaya kode yang sudah ada di repositori.

## 7. Database

- DBMS: MySQL 8.0.42 (Laragon), nama database `biztrack`, charset `utf8mb4`, collation `utf8mb4_unicode_ci`.
- Setiap perubahan skema harus melalui migration baru. Jangan mengubah migration yang sudah pernah dijalankan di database pengguna.
- Jangan menjalankan `migrate:fresh`, `db:wipe`, atau `db:seed` pada database kerja pengguna.
- Jangan menyimpan saldo, profit, atau total lain di kolom; selalu hitung dari `transactions` agar laporan konsisten.
- Jangan menghapus data pengguna. Hapus transaksi hanya lewat fitur hapus resmi.

## 8. Keamanan

- Halaman selain setup/login wajib dilindungi middleware `auth`.
- `/setup` hanya boleh membuat akun bila tabel `users` kosong; setelah ada satu akun, `/setup` tidak boleh membuat akun baru.
- Jangan membuat halaman registrasi publik.
- Password disimpan dengan hash Laravel; jangan pernah menyimpan password mentah.
- Login memakai session Laravel, proteksi CSRF, dan rate limit percobaan gagal.
- Jangan menulis kredensial atau isi `.env` ke repositori, dokumentasi, issue/PR, atau jawaban.
- Aplikasi hanya untuk jaringan lokal (Wi-Fi rumah). Jangan mengarahkan pengguna membuka port ke internet.

## 9. Testing dan Validasi

- Gunakan `php artisan test`. Minimal cakupan wajib:
  - Unit test `KeuanganService`: profit bulanan, total masuk/keluar, saldo kumulatif, saldo negatif, batas bulan, bulan kosong, kerugian, beli stok tidak mengurangi profit, operasional/lain-lain mengurangi profit.
  - Feature test setup/login/logout, CRUD penjualan dan pengeluaran, validasi, tanggal masa depan ditolak, kategori tidak dapat diubah saat edit, peringatan saldo negatif, ekspor CSV.
- Test tidak boleh memakai database kerja `biztrack`. Gunakan SQLite in-memory atau database test terpisah yang dikonfigurasi di `phpunit.xml`.
- Setelah mengubah kode, jalankan test yang relevan lalu seluruh test. Jangan menganggap selesai bila test gagal karena perubahan Anda.
- Lakukan minimal satu kali uji manual dari browser HP lewat Wi-Fi rumah sebelum menyatakan fitur selesai.

## 10. Alur Kerja Implementasi (di dalam branch issue)

1. Periksa `docs/SESSION.md` dan `docs/TASKS.md`.
2. Pilih task berikutnya yang belum selesai; jangan lompat ke fitur di luar urutan tanpa alasan.
3. Implementasikan perubahan kecil dan terfokus di branch issue yang sudah dibuat.
4. Jalankan test/validasi yang relevan.
5. Perbarui `docs/TASKS.md` (centang status) dan `docs/SESSION.md` (kondisi terakhir dan langkah berikutnya), lalu commit.
6. Ikuti langkah 5-7 pada bagian 3 (push, buat PR ke `main`, laporkan tautan PR).

## 11. File yang Tidak Boleh Diubah Sembarangan

- Dokumen 11 file di `docs/` adalah sumber acuan; perubahan aturan bisnis harus disetujui pengguna dan dicatat di `docs/DECISIONS.md`.
- `issue.md` di akar repositori bersifat sementara: dibuat, dijadikan GitHub issue, lalu dihapus sesuai bagian 3.
- Jangan menempatkan 11 dokumen di akar repositori; tetap di `docs/`.

## 12. Definition of Done

Sebuah task dianggap selesai bila:

- Sesuai `docs/REQUIREMENTS.md`, `docs/BUSINESS_RULES.md`, `docs/API_CONTRACT.md`, dan `docs/UI_UX_GUIDELINES.md`.
- Validasi dan pesan berbahasa Indonesia.
- Test relevan lulus.
- Tidak ada fitur di luar ruang lingkup.
- Tampilan berfungsi di layar HP dan laptop.
- `docs/TASKS.md` dan `docs/SESSION.md` diperbarui.
- Perubahan sudah di-commit di branch issue dan PR ke `main` dibuat.