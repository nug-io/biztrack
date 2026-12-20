# SESSION.md — Kondisi Terakhir dan Langkah Selanjutnya

Terakhir diperbarui: 20 Desember 2026.

## Kondisi Proyek Saat Ini

- **Tahap 1 (Interview): selesai.**
- **Tahap 2 (Analisis): disetujui pengguna** pada 20 Desember 2026 (P2 profit, saldo kumulatif, semua transaksi, tanpa tanggal masa depan, backup manual, setup akun pertama, kolom CSV, Laravel + Blade + MySQL, Laragon, ringkasan saja).
- **Tahap 3 (Dokumentasi): selesai** — 11 dokumen ada di folder `docs/`.
- **Aplikasi selesai (Fase 0-4):** T-01 s.d. T-14 sudah di-merge ke `main` (termasuk PR #27 T-12, PR #29 T-13, dan PR #31 T-14). Tidak ada issue/PR terbuka.
- Semua file (`.md` dan lain-lain) sudah dikelompokkan; `issue.md` lama sudah dihapus oleh pengguna.
- Repositori GitHub `nug-io/biztrack` aktif; `main` default branch; semua task Fase 0-3 dan T-12/T-13 sudah di-merge via PR.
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
- Database target: MySQL `biztrack` sudah dibuat dan ter-migrate. Per 20 Desember 2026 kondisi database kerja: `users=1` (akun pertama sudah dibuat pengguna lewat `/setup`), `transactions=0`.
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
5. Fase 2 dan 3 selesai (T-07 s.d. T-11 sudah di-merge). Fase 4 selesai: T-12 (PR #27), T-13 (PR #29), T-14 (PR #31) sudah di-merge.
6. ~~T-12 s.d. T-14~~ — selesai dan sudah di-merge. Seluruh task `docs/TASKS.md` tuntas.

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

## Hasil T-14 (Uji Manual dan Panduan)

- IP laptop di Wi-Fi rumah (20 Desember 2026): `192.168.1.8` (interface Ethernet). Dari laptop, `http://192.168.1.8:8000/up` merespons 200 dan `http://192.168.1.8:8000/login` 302 saat server dijalankan `--host=0.0.0.0 --port=8000`. Uji dari browser HP fisik lewat Wi-Fi rumah belum dilakukan agent (perlu dicek pengguna; pastikan firewall mengizinkan `php.exe` di Private network).
- Port 8000 tersedia saat pengujian.
- Uji end-to-end di MySQL memakai database terpisah sementara `biztrack_test` (sudah dihapus kembali setelah pengujian; database kerja `biztrack` tidak disentuh saat pengujian; setelah pengujian pengguna membuat akun pertama lewat `/setup` sehingga `users=1`, `transactions=0`): setup akun -> ringkasan kosong -> catat penjualan -> catat pengeluaran operasional -> beli stok (warning saldo negatif) -> ringkasan 5 angka -> CSV (BOM `EF BB BF`, header dan baris sesuai, terverifikasi byte-level) -> edit penjualan (jenis tetap `sale`, nilai berubah) -> hapus beli stok -> ringkasan akhir berubah konsisten -> logout -> login ulang. Semua langkah sesuai.
- Semua test otomatis lulus: 105 test, 587 assertion (SQLite in-memory).
- Catatan lingkungan: PHP 8.4.2 Laragon belum mengaktifkan `pdo_sqlite`/`sqlite3` di `php.ini`; test sementara dijalankan dengan `-d extension=pdo_sqlite -d extension=sqlite3` (lihat `docs/TECHNICAL_SPECIFICATION.md` 6.4). `php artisan test` baru bisa dipakai setelah ekstensi diaktifkan permanen.
- Composer bawaan Laragon (2.0.9) terlalu tua untuk Laravel 13; sementara dipakai Composer 2.11.4 dari `%TEMP%\composer2.phar`. Belum di-upgrade permanen di Laragon.
- Database MySQL `biztrack` sudah ada di Laragon dan sudah ter-migrate. Kredensial database hanya disimpan di `.env` lokal dan tidak boleh ditulis di dokumentasi.

## Backup dan Restore Manual (Ringkas)

- Backup: `& 'D:\dev\laragon\bin\mysql\mysql-8.0.42-winx64\bin\mysqldump.exe' -u root biztrack > D:\backup\biztrack-YYYY-MM-DD.sql` (tambahkan `-p` bila user MySQL berpassword).
- Restore: `& 'D:\dev\laragon\bin\mysql\mysql-8.0.42-winx64\bin\mysql.exe' -u root biztrack < D:\backup\biztrack-YYYY-MM-DD.sql` saat aplikasi tidak dipakai.
- Detail lengkap di `docs/TECHNICAL_SPECIFICATION.md` bagian 6.5-6.6.

## Catatan untuk Agent Berikutnya

- Saat pengguna menyebut "laragon", lokasinya **`D:\dev\laragon`** — jangan mencari di tempat lain.
- Ikuti alur Git/GitHub di bagian atas tanpa menunggu instruksi ulang.
- Jangan menjalankan `migrate:fresh` pada database kerja pengguna.
- Jangan menambah fitur di luar `docs/REQUIREMENTS.md` tanpa persetujuan pengguna.
- Setelah setiap task, perbarui `docs/TASKS.md` dan file ini.