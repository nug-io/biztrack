# BizTrack

Aplikasi web pencatatan uang masuk dan uang keluar untuk usaha jualan online milik satu pengguna. Laravel + Blade + MySQL, dipakai lokal di laptop dan diakses dari HP lewat Wi-Fi rumah.

## Dokumentasi

Semua perencanaan dan aturan proyek ada di folder `docs/`:

- `docs/AGENTS.md` — instruksi kerja AI coding agent dan alur Git/GitHub.
- `docs/PROJECT.md`, `docs/REQUIREMENTS.md`, `docs/BUSINESS_RULES.md`
- `docs/TECHNICAL_SPECIFICATION.md`, `docs/DATABASE_DESIGN.md`, `docs/API_CONTRACT.md`, `docs/UI_UX_GUIDELINES.md`
- `docs/TASKS.md`, `docs/DECISIONS.md`, `docs/SESSION.md`

## Lingkungan

- Laragon di `D:\dev\laragon` (PHP 8.4.2, MySQL 8.0.42).
- Database MySQL: `biztrack`.
- Framework: Laravel 13.

## Menjalankan

```powershell
php artisan serve --host=0.0.0.0 --port=8000
```