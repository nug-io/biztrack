# SESSION.md — Kondisi Terakhir dan Langkah Selanjutnya

Terakhir diperbarui: 20 Desember 2026.

## Kondisi Proyek Saat Ini

- **Tahap 1 (Interview): selesai.**
- **Tahap 2 (Analisis): disetujui pengguna** pada 20 Desember 2026 (P2 profit, saldo kumulatif, semua transaksi, tanpa tanggal masa depan, backup manual, setup akun pertama, kolom CSV, Laravel + Blade + MySQL, Laragon, ringkasan saja).
- **Tahap 3 (Dokumentasi): selesai** — 11 dokumen ada di folder `docs/`.
- **Kode aplikasi sudah mulai dibuat:** T-01 (scaffold Laravel 13.48.0) dan T-02 (skema database) sudah di-merge ke `main`. T-03 (model `Transaction`, `KeuanganService`, helper format, unit test) sudah di-merge ke `main`. T-04 (setup akun pertama, middleware `RedirectIfNoUser`, layout auth) sudah di-merge ke `main`. T-05 (login/logout, rate limit 5 percobaan/menit, view login) sudah di-merge ke `main`. T-06 (layout internal, navigasi, flash message, CSS responsif) sudah di-merge ke `main`. T-07 (form dan penyimpanan transaksi penjualan, peringatan saldo negatif) sudah di-merge ke `main`. T-08 (form dan penyimpanan transaksi pengeluaran 3 kategori, peringatan saldo negatif) sudah di-merge ke `main`. T-09 (riwayat per bulan, edit dengan jenis tetap, hapus dengan konfirmasi) sudah di-merge ke `main`. T-10 (ringkasan bulanan 5 angka, pemilih bulan, kartu saldo negatif merah) sudah di-merge ke `main`. T-11 (ekspor CSV streaming UTF-8 BOM per bulan) sudah di-merge ke `main`. T-12 (unit test KeuanganService) sudah di-merge ke `main`. T-13 (feature test: otorisasi rute, alur end-to-end) selesai di branch `feature/t-13-feature-test` dan menunggu PR di-merge.
- Semua file (`.md` dan lain-lain) sudah dikelompokkan; `issue.md` lama sudah dihapus oleh pengguna.
- Repositori GitHub `nug-io/biztrack` masih **kosong** (belum ada commit, belum ada branch `main` di remote). Lokal di branch `master`, belum ada commit.
- Repositori lokal sudah terhubung ke `origin` `https://github.com/nug-io/biztrack.git`; `gh` login sebagai `nug-io`.

## File di Repositori

| Lokasi | Isi |
|---|---|
| `docs/AGENTS.md` | instruksi utama AI coding agent |
| `docs/PROJECT.md` | gambaran proyek |
| `docs/REQUIREMENTS.md` | kebutuhan fungsional dan non-fungsional |
| `docs/BUSINESS_RULES.md` | aturan bisnis |
| `docs/TECHNICAL_SPECIFICATION.md` | spesifikasi teknis |
| `docs/DATABASE_DESIGN.md` | desain database |
| `docs/API_CONTRACT.md` | kontrak rute HTTP |
| `docs/UI_UX_GUIDELINES.md` | panduan UI/UX |
| `docs/TASKS.md` | daftar task dan status |
| `docs/DECISIONS.md` | catatan keputusan |
| `docs/SESSION.md` | file ini |
| `issue.md` | sementara, dibuat/dihapus per issue sesuai alur kerja pengguna |

Semua dokumen merujuk path `docs/...` untuk file dokumentasi.

## Lingkungan Pengguna

- Laragon terpasang di **`D:\dev\laragon`**.
- PHP: `D:\dev\laragon\bin\php\php-8.4.2-nts-Win32-vs17-x64\php.exe` (dan 8.2.28).
- Composer: `D:\dev\laragon\bin\composer\composer.phar` (Composer 2.0.9; bila ada peringatan deprecated saat dijalankan dengan PHP 8.4, tidak menghentikan eksekusi).
- MySQL: `D:\dev\laragon\bin\mysql\mysql-8.0.42-winx64\bin\mysql.exe` (versi 8.0.42).
- Database target: MySQL `biztrack` (belum dibuat).
- GitHub CLI: `C:\Program Files\GitHub CLI\gh.exe`, login sebagai `nug-io`.
- Akses aplikasi: laptop sebagai server, HP lewat Wi-Fi rumah.

## Alur Kerja Wajib Pengguna (Git/GitHub)

Untuk setiap task:

1. Buat `issue.md` di akar repositori.
2. `gh issue create --title "<judul>" --body-file issue.md` (repo `nug-io/biztrack`).
3. Hapus `issue.md`.
4. Buat branch dari `main`, implementasikan issue.
5. Commit, push, lalu buat PR ke `main` (`gh pr create --base main --head <branch>` dengan `Closes #<issue>` di body).
6. Laporkan tautan PR dan tunggu review/merge; jangan merge sendiri.
7. Setelah merge, ulangi untuk issue berikutnya.

## Langkah Selanjutnya (Urutan Pasti)

0. ~~Persiapan repo (sekali saja)~~ — selesai: branch `main` sudah dibuat, dokumentasi + `.gitignore` sudah di-commit dan di-push; `main` sudah default branch di GitHub.
1. ~~T-01 Scaffold Laravel~~ — selesai di branch `feature/t-01-scaffold` (PR menunggu review/merge).
2. ~~T-02 Skema database~~ — selesai di branch `feature/t-02-skema-database` (PR menunggu review/merge).
3. ~~T-03 Model `Transaction` + `KeuanganService` + helper format~~ — selesai dan sudah di-merge (PR #9).
4. Fase 1 (T-04..T-06) selesai: PR #11, #13, #15 sudah di-merge.
5. Fase 2 dan 3 selesai (T-07 s.d. T-11 sudah di-merge). Fase 4: T-12 sudah di-merge (PR #27); T-13 selesai di branch `feature/t-13-feature-test` (PR menunggu review/merge); berikutnya T-14 Uji Manual dan Panduan.
6. T-12 s.d. T-14 (unit test, feature test, uji manual HP, serah terima).

Detail setiap task: `docs/TASKS.md`. Aturan kerja agent: `docs/AGENTS.md` (termasuk bagian 3 tentang alur Git/GitHub).

## Keputusan yang Sudah Final (Ringkas)

- Profit bulanan P2 = laba kotor penjualan − Operasional − Lain-lain; Beli stok tidak mengurangi profit.
- Saldo kas kumulatif mulai 0, saldo negatif diizinkan + peringatan.
- Jumlah transaksi = semua transaksi bulan itu.
- Tanggal mundur boleh, tanggal masa depan ditolak.
- Penjualan tidak pernah otomatis mencatat uang keluar.
- Kategori: Penjualan / Beli stok barang / Operasional / Lain-lain.
- Login username + password; setup akun sekali lewat `/setup`.
- CSV per bulan; backup/restore manual MySQL.
- Dokumentasi dikelompokkan di `docs/`.

## Hal yang Belum Diketahui / Perlu Dicek Saat Implementasi

- Database MySQL `biztrack` sudah ada di Laragon dan sudah berisi tabel default Laravel (`users`, `cache`, `jobs`, `sessions`, `migrations`). Kredensial database hanya disimpan di `.env` lokal dan tidak boleh ditulis di dokumentasi.
- Composer bawaan Laragon (2.0.9) terlalu tua untuk Laravel 13; sementara dipakai Composer 2.11.4 dari `%TEMP%\composer2.phar`. Belum di-upgrade permanen di Laragon.
- Alamat IP laptop di Wi-Fi rumah (akan dicari saat T-14).
- Apakah port 8000 tersedia atau perlu port lain.

## Catatan untuk Agent Berikutnya

- Saat pengguna menyebut "laragon", lokasinya **`D:\dev\laragon`** — jangan mencari di tempat lain.
- Ikuti alur Git/GitHub di bagian atas tanpa menunggu instruksi ulang.
- Jangan menjalankan `migrate:fresh` pada database kerja pengguna.
- Jangan menambah fitur di luar `docs/REQUIREMENTS.md` tanpa persetujuan pengguna.
- Setelah setiap task, perbarui `docs/TASKS.md` dan file ini.