# Sistem Informasi Inventori Gudang Suku Cadang Kendaraan

Sistem mencatat pergerakan suku cadang di satu gudang: penerimaan barang dari pemasok,
pengeluaran barang berdasarkan permintaan Bagian Penjualan, pemantauan stok dengan
peringatan ketika stok mencapai atau berada di bawah batas minimum, serta laporan stok
dan mutasi per periode untuk Kepala Gudang. Akses dibatasi dengan login per peran.

Kelompok Waterfall - Rekayasa Perangkat Lunak (CBK3FAB3), Telkom University.

## Tech Stack

- PHP 8.1+ (prosedural, ekstensi mysqli)
- MySQL 8 / MariaDB 10.4+
- HTML, CSS, Bootstrap 5.3 (disertakan di `assets/vendor`, tidak perlu internet)
- XAMPP untuk lingkungan lokal

## Instalasi

1. Install XAMPP, lalu jalankan **Apache** dan **MySQL** dari XAMPP Control Panel.
2. Letakkan folder `Prototype_Inventori` di `C:\xampp\htdocs\`.
3. Salin `config/config.example.php` menjadi `config/config.php`,
   lalu sesuaikan username dan password MySQL bila berbeda.
4. Buka `http://localhost/phpmyadmin`, pilih tab **Import**, lalu import `database.sql`.
   Database `db_inventori_gudang` beserta tabel, data barang, dan akun contoh dibuat otomatis.
5. Buka `http://localhost/Prototype_Inventori/` lalu login.

> Import ulang `database.sql` akan menghapus seluruh data dan mengembalikan database ke kondisi awal.

## Akun Demo dan Hak Akses

| Peran            | Username    | Password       | Menu yang dapat diakses                             |
|------------------|-------------|----------------|-----------------------------------------------------|
| Admin Gudang     | `admin`     | `admin123`     | Daftar Barang (UC-03), Barang Masuk + Bukti (UC-01) |
| Bagian Penjualan | `penjualan` | `penjualan123` | Permintaan Barang Keluar (UC-02)                    |
| Kepala Gudang    | `kepala`    | `kepala123`    | Laporan Stok & Mutasi (UC-04)                       |

Password disimpan sebagai hash bcrypt (`password_hash`). Membuka halaman di luar hak akses
akan ditolak dan pengguna diarahkan kembali ke halaman perannya.

## Fitur per Use Case

| Use Case | Halaman | Isi |
|----------|---------|-----|
| UC-01 Kelola Barang Masuk | `barang_masuk.php`, `bukti_penerimaan.php` | Validasi data, pemeriksaan fisik Sesuai/Tidak Sesuai, tambah stok dalam satu DB transaction, riwayat, cetak bukti penerimaan |
| UC-02 Kelola Barang Keluar | `barang_keluar.php` | Nama peminta terisi dari akun, validasi, kunci baris stok (`SELECT ... FOR UPDATE`), tolak bila stok tidak cukup, kurangi stok, peringatan restok |
| UC-03 Pantau Stok | `index.php` | Daftar stok, ringkasan, pencarian, filter Perlu Restok |
| UC-04 Buat Laporan Stok dan Mutasi | `laporan.php` | Validasi periode, rekap masuk/keluar per barang, peringatan restok, rincian transaksi, cetak |
| UC-05 Login | `login.php`, `logout.php` | Verifikasi akun, kunci 15 menit setelah 5 kali gagal, sesi, menu dan pembatasan akses sesuai peran |
| UC-06 Periksa Stok Minimum | `includes/fungsi.php` | Status Aman / Perlu Restok / Habis, dipakai UC-02, UC-03, UC-04 |

## Struktur Folder

```
Prototype_Inventori/
├── index.php               UC-03 Daftar Barang (Admin Gudang)
├── barang_masuk.php        UC-01 Barang Masuk (Admin Gudang)
├── bukti_penerimaan.php    UC-01 Cetak bukti penerimaan
├── barang_keluar.php       UC-02 Barang Keluar (Bagian Penjualan)
├── laporan.php             UC-04 Laporan Stok dan Mutasi (Kepala Gudang)
├── login.php / logout.php  UC-05 Login
├── database.sql            Struktur tabel D1, D2, D3, pengguna + data contoh
├── config/                 Koneksi database (config.php tidak di-commit)
├── includes/               Fungsi validasi, akses data, autentikasi, laporan, layout
├── tests/                  White box testing basis path (hanya lewat command line)
└── assets/                 CSS dan Bootstrap
```

## Aturan Bisnis yang Diterapkan

1. Kode barang unik dan wajib diisi.
2. Transaksi hanya untuk barang yang terdaftar di Data Barang.
3. Jumlah barang masuk dan keluar harus bilangan bulat lebih dari nol.
4. Tanggal transaksi tidak boleh melebihi hari ini.
5. Barang masuk hanya dicatat jika hasil pemeriksaan fisik **Sesuai**.
6. Barang keluar ditolak jika jumlah melebihi stok tersedia; stok tidak pernah negatif.
7. Penyimpanan transaksi dan perubahan stok dilakukan dalam satu DB transaction.
8. Barang ditandai **Perlu Restok** jika `jumlah_stok <= stok_minimum`, dan **Habis** jika stok 0.
9. Periode laporan valid jika format tanggal benar dan tanggal awal ≤ tanggal akhir.
10. Setiap halaman hanya dapat dibuka oleh peran yang berhak.

## Keamanan Dasar

- Prepared statement untuk semua query yang memakai input pengguna.
- `htmlspecialchars` untuk semua data yang ditampilkan.
- Token CSRF pada setiap form (termasuk login dan logout).
- Password di-hash dengan bcrypt; pesan login gagal tidak menyebut bagian yang salah.
- Akun dikunci 15 menit setelah 5 kali login gagal berturut-turut.
- `.htaccess` menolak akses langsung ke `database.sql`, `README.md`, `config/`, `includes/`, dan `tests/`.
- ID sesi diganti saat login dan logout; cookie sesi `HttpOnly` dan `SameSite=Lax`.
- CHECK constraint di database mencegah stok dan jumlah transaksi bernilai tidak valid.
- Kredensial database disimpan di `config/config.php` yang tidak di-commit.

## Pengujian White Box

```
php tests/whitebox.php --yes
```

Menjalankan 43 kasus basis path pada sembilan fungsi. Skrip membuat ulang database dari `database.sql`,
jadi jalankan hanya pada database lokal.

## Batasan

- Satu lokasi gudang; tidak menangani pembayaran, harga, atau faktur.
- Tidak membuat pesanan pembelian otomatis; hanya peringatan restok.
- Data master barang (termasuk stok minimum) dan akun pengguna diisi melalui `database.sql`.
