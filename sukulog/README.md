# sukulog — Sistem Informasi Inventori Gudang Suku Cadang

Aplikasi web inventori gudang suku cadang kendaraan berbasis **Laravel 13**, **PHP 8.4**, dan **MariaDB** (kompatibel MySQL). Pencatatan stok memakai metode **FIFO (First In, First Out)** dengan transaksi database dan penguncian baris untuk menjaga konsistensi stok.

## Fitur Utama

- Login berbasis peran dengan proteksi CSRF dan pembatasan percobaan login.
- Manajemen stok barang, pencarian langsung saat mengetik dengan debounce, filter status, dan halaman stok minimum.
- Pencatatan barang masuk beserta pembuatan batch stok dan cetak bukti penerimaan.
- Permintaan barang keluar dengan pengurangan stok FIFO per batch.
- Laporan stok & mutasi per periode, peringatan restok, rincian transaksi, dan mode cetak.

## Prasyarat

- PHP 8.4 dengan ekstensi `pdo_mysql`, `mysqli`, `mbstring`, `openssl`, dan ekstensi standar Laravel.
- Composer 2.x.
- MariaDB / MySQL yang berjalan lokal (misalnya lewat XAMPP).
- Tidak memerlukan Node.js/npm; aset CSS/JS sudah tersedia di `public/assets`.

## Instalasi Lokal

Jalankan dari folder `sukulog/`:

```bash
composer install
cp .env.example .env
# Windows PowerShell: Copy-Item .env.example .env

# Buat database `sukulog` dan `sukulog_testing` di MariaDB/MySQL,
# lalu sesuaikan DB_HOST, DB_PORT, DB_USERNAME, DB_PASSWORD, DB_DATABASE di .env bila perlu.

php artisan key:generate
php artisan migrate:fresh --seed
php artisan serve
```

Buka `http://127.0.0.1:8000` di browser. File `.env` bersifat lokal dan sudah di-ignore oleh `.gitignore`; jangan commit kredensial atau `APP_KEY` asli.

## Akun Demo

Seeder membuat 3 akun berikut:

| Username | Password | Peran | Nama | Akses Utama |
| --- | --- | --- | --- | --- |
| `admin` | `admin123` | Admin Gudang | Andi Pratama | Daftar Barang, Stok Minimum, Barang Masuk |
| `penjualan` | `penjualan123` | Bagian Penjualan | Budi Santoso | Permintaan Barang Keluar |
| `kepala` | `kepala123` | Kepala Gudang | Citra Lestari | Laporan Stok & Mutasi |

## Ringkasan Alur FIFO

- **Barang masuk (Admin Gudang):** penerimaan hanya disimpan jika hasil pemeriksaan fisik `Sesuai`. Dalam satu transaksi database, aplikasi menyimpan `barang_masuk`, membuat baris `batch_stok` baru (`jumlah_awal = jumlah_sisa = jumlah`), mengunci baris `data_barang` dengan `SELECT ... FOR UPDATE`, lalu menambah `jumlah_stok`.
- **Barang keluar (Bagian Penjualan):** nama peminta selalu diambil dari akun yang sedang login. Dalam satu transaksi database, aplikasi mengunci baris `data_barang`, menolak permintaan jika stok tidak cukup tanpa mengubah data, lalu mengambil stok dari `batch_stok` berurutan `tanggal_masuk` lalu `id` (FIFO) dengan penguncian baris. Setiap potongan dicatat di `pemakaian_batch`, transaksi dicatat di `barang_keluar`, dan `jumlah_stok` dikurangi.
- **Invariant stok:** total `batch_stok.jumlah_sisa` untuk suatu barang selalu sama dengan `data_barang.jumlah_stok`.
- **Status stok:** `jumlah_stok = 0` → **Habis**; `jumlah_stok <= stok_minimum` → **Perlu Restok**; selain itu → **Aman**.

## Verifikasi

Jalankan dari folder `sukulog/`:

```bash
php artisan test
vendor/bin/pint --test
```

Catatan:

- `php artisan test` memakai database `sukulog_testing` sesuai `phpunit.xml` dan menjalankan `RefreshDatabase`; pastikan database tersebut ada dan hanya berisi data uji.
- `php artisan migrate:fresh --seed` akan mengosongkan database pengembangan `sukulog` lalu mengisi ulang data awal dan akun demo.
