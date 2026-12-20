# TASKS.md — Rencana Kerja BizTrack

Legenda status: `[ ]` belum, `[~]` sedang dikerjakan, `[x]` selesai.

Semua task mengikuti `docs/AGENTS.md`, termasuk alur Git/GitHub di bagian 3 (buat `issue.md` → submit GitHub issue → hapus `issue.md` → branch → implementasi → commit → push → PR ke `main`). Jangan lompat urutan tanpa alasan; task yang lebih kecil boleh digabung dalam satu iterasi.

## Fase 0 — Fondasi

- [x] **T-01 Scaffold Laravel**
  - Buat proyek Laravel baru di akar repositori ini (tanpa menghapus folder `docs/` dan isinya).
  - Konfigurasi `.env` (`APP_NAME=BizTrack`, `APP_TIMEZONE=Asia/Jakarta`, MySQL `biztrack`).
  - Pastikan `php artisan key:generate` dan aplikasi terbuka di browser.
  - **Kriteria:** halaman default Laravel tampil; `composer install` bersih; tidak ada package tambahan.

- [x] **T-02 Skema Database**
  - Modifikasi migration `users`: kolom `username` unik (3–50), hapus `email`; `name` tetap ada.
  - Migration `transactions` sesuai `docs/DATABASE_DESIGN.md` (kolom, enum, index, FK).
  - Migration `sessions` dan `cache` (bawaan Laravel) aktif.
  - **Kriteria:** `php artisan migrate` sukses di database `biztrack`; struktur sesuai dokumen.

- [x] **T-03 Model dan Service Keuangan**
  - `Transaction` model: fillable, cast, scope `inMonth`, `ofType`, label kategori.
  - `App\Services\KeuanganService` dengan `monthlySummary`, `cashBalanceOn`, `cashBalanceAsOfToday`, `saleProfit`.
  - Helper `format_rupiah` dan `format_tanggal`.
  - **Kriteria:** unit test service (T-12) lulus; tidak ada rumus keuangan di view.

## Fase 1 — Akun dan Akses

- [x] **T-04 Setup Akun Pertama**
  - `SetupController`, `SetupRequest`, view `auth/setup.blade.php`.
  - Middleware pengarah: bila `users` kosong, halaman internal dialihkan ke `/setup`; bila ada, `/setup` dialihkan ke `/login`.
  - Login otomatis setelah setup.
  - **Kriteria:** akun pertama bisa dibuat sekali; percobaan kedua ditolak; password ter-hash.

- [x] **T-05 Login dan Logout**
  - `LoginController`, `LoginRequest`, view `auth/login.blade.php`.
  - Session regenerate saat login, invalidate saat logout.
  - Rate limit `throttle:5,1`; pesan gagal Bahasa Indonesia.
  - Grup rute internal dengan middleware `auth`; login/setup dengan `guest`.
  - **Kriteria:** FR-02 terpenuhi; halaman internal tidak dapat diakses tanpa login.

- [x] **T-06 Layout dan Navigasi**
  - `layouts/app.blade.php`, `layouts/auth.blade.php`, `public/css/app.css`, `public/js/app.js`.
  - Header, menu Ringkasan/Riwayat/Keluar, flash message, tampilan responsif.
  - **Kriteria:** tampil rapi di 360 px dan desktop; tanpa CDN.

## Fase 2 — Transaksi

- [x] **T-07 Catat Penjualan**
  - Form tambah, `StoreSaleRequest`, simpan transaksi `sale`.
  - Peringatan saldo negatif setelah simpan.
  - **Kriteria:** FR-03 terpenuhi; harga jual < harga beli diperbolehkan.

- [x] **T-08 Catat Pengeluaran**
  - Form tambah dengan 3 kategori, `StoreExpenseRequest`, simpan `stock_purchase`/`operational`/`other`.
  - Peringatan saldo negatif setelah simpan.
  - **Kriteria:** FR-04 terpenuhi.

- [x] **T-09 Riwayat, Edit, Hapus**
  - Daftar per bulan, pemilih bulan, tampilan nilai sesuai jenis.
  - Edit dengan jenis tetap (tidak dapat diubah), `UpdateSaleRequest`, `UpdateExpenseRequest`.
  - Hapus dengan konfirmasi; peringatan saldo negatif setelah hapus.
  - **Kriteria:** FR-05, FR-06, FR-07 terpenuhi.

## Fase 3 — Laporan dan Ekspor

- [x] **T-10 Ringkasan Bulanan**
  - Halaman `/` dengan 5 angka, pemilih bulan, catatan rumus, kartu saldo negatif merah.
  - **Kriteria:** FR-08, FR-09 terpenuhi; angka konsisten dengan riwayat.

- [x] **T-11 Ekspor CSV**
  - `ExportController` streaming CSV UTF-8 BOM, nama file, kolom dan urutan sesuai `docs/API_CONTRACT.md`.
  - **Kriteria:** FR-10 terpenuhi; file terbuka benar di Excel.

## Fase 4 — Pengujian dan Serah Terima

- [x] **T-12 Unit Test Keuangan**
  - Kasus: total masuk/keluar, profit P2, beli stok tidak mengurangi profit, operasional/lain-lain mengurangi profit, saldo kumulatif, batas bulan (awal/akhir), bulan kosong, kerugian, saldo negatif, profit per transaksi.
  - **Kriteria:** semua unit test lulus memakai SQLite in-memory.

- [x] **T-13 Feature Test**
  - Setup, login/logout, rate limit, CRUD penjualan & pengeluaran, validasi (termasuk tanggal masa depan), jenis tidak berubah saat edit, peringatan saldo negatif, ekspor CSV.
  - **Kriteria:** `php artisan test` lulus seluruhnya.

- [ ] **T-14 Uji Manual dan Panduan**
  - Uji dari browser laptop dan HP lewat Wi-Fi.
  - Perbarui `docs/TECHNICAL_SPECIFICATION.md` bila langkah menjalankan berbeda dari kenyataan.
  - Tulis catatan singkat cara backup/restore di `docs/SESSION.md` bila perlu.
  - **Kriteria:** aplikasi dapat dipakai end-to-end; dokumentasi sesuai kondisi nyata.

## Status Ringkas

| Fase | Task | Status |
|---|---|---|
| 0 | T-01..T-03 selesai | T-01 [x], T-02 [x], T-03 [x] |
| 1 | T-04..T-06 selesai | T-04 [x], T-05 [x], T-06 [x] |
| 2 | T-07..T-09 selesai | T-07 [x], T-08 [x], T-09 [x] |
| 3 | T-10, T-11 selesai | T-10 [x], T-11 [x] |
| 4 | T-12, T-13 selesai; T-14 belum | T-12 [x], T-13 [x] |