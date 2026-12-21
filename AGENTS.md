# AGENTS.md

Procedural PHP 8.1+ + mysqli inventory web app (XAMPP/local, no Composer/npm, no framework, no build step). UI, comments, and messages are in Indonesian; keep that.

## Setup & verification

- No existing `config/config.php` is committed (gitignored). Copy `config/config.example.php` -> `config/config.php` (DB: `db_inventori_gudang`, local MySQL/XAMPP running).
- Syntax check: `php -l <file>.php` (no linter configured).
- White-box test suite (43 cases, 9 functions): `php tests/whitebox.php --yes` from repo root. Exit 0 only if all pass.
  - **Destructive**: it drops and recreates all tables from `database.sql` at start and end. Only run against a local test database.
  - Requires `config/config.php` and MySQL running; it also opens a second raw connection to test row-lock release.
  - Expectations are exact strings/paths hardcoded in `tests/whitebox.php`. Changing validation messages, error keys, or seed data in `database.sql` (items like `PLM-002`, `TRM-001`, `TRM-002`, `KLS-001`, and the `kepala` account) breaks tests — update the test file alongside logic changes.
  - Do not "fix" the tests by weakening assertions; tests reflect documented business rules in `README.md`.

## Architecture

- Root scripts (`index.php`, `barang_masuk.php`, `bukti_penerimaan.php`, `barang_keluar.php`, `laporan.php`, `login.php`, `logout.php`) are page controllers: `require` config/includes, call `wajib_login([PERAN_*])`, handle `POST` (always check `csrf_valid(...)` first), then include `includes/header.php` / `includes/footer.php`.
- Business logic and pure/testable units live in `includes/*.php` (`fungsi.php`, `barang.php`, `barang_masuk.php`, `barang_keluar.php`, `laporan.php`, `auth.php`) and are shared by pages and `tests/whitebox.php`. Put new logic in `includes/` functions, not inline in pages, so it stays testable.
- `includes/auth.php`: role constants (`PERAN_ADMIN_GUDANG`, `PERAN_BAGIAN_PENJUALAN`, `PERAN_KEPALA_GUDANG`). Role->menu and landing-page mapping is `daftar_peran()`; adding a page or changing role access requires editing it there.
- Database schema has no migrations: edit `database.sql` directly (tables: `data_barang` D1, `barang_masuk` D2, `barang_keluar` D3, `pengguna`). It has CHECK constraints and foreign keys (RESTRICT) — rely on DB errors for integrity and keep stock updates inside `mysqli_begin_transaction`.
- Stock changes must be transactional: `barang_masuk` inserts + `tambah_stok_barang`; `barang_keluar` uses `ambil_stok_untuk_diperbarui` (`SELECT ... FOR UPDATE`), rejects if insufficient, then inserts + `kurangi_stok_barang`. Preserve this locking pattern.
- Status rule (UC-06): `jumlah_stok === 0` -> Habis (checked first), `<= stok_minimum` -> Perlu Restok, else Aman (`info_status_stok()` in `includes/fungsi.php`).

## Conventions & gotchas

- Escape all output via `e()` (`htmlspecialchars` with ENT_QUOTES UTF-8); use prepared statements for any user input.
- CSRF token on every POST form (including logout in `includes/header.php`); sessions are centralized in `mulai_sesi()` (custom cookie name, HttpOnly, SameSite=Lax).
- `config/koneksi.php` sets timezone `Asia/Jakarta` and turns mysqli errors into exceptions (`MYSQLI_REPORT_STRICT`); connection failure shows `halaman_error_koneksi()`. `db_koneksi()` is a per-process singleton.
- Root `.htaccess` denies web access to `database.sql`, `README.md`, hidden files; `.htaccess` files in `config/`, `includes/`, `tests/` deny direct access — keep this when adding new internal directories.
- `tests/whitebox.php` is CLI-only (guards `PHP_SAPI`), thrashes the DB, and uses hardcoded SQL with seed codes; don't expose it via web.
- Keep `README.md` (business rules BR list, use cases UC-01..06, demo accounts) consistent when changing behavior or schema.

## Agent skills

### Issue tracker

Issues live as markdown files under `.scratch/`. See `docs/agents/issue-tracker.md`.

### Domain docs

Single-context. See `docs/agents/domain.md`.
