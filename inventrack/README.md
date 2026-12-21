# inventrack

Sistem Informasi Inventori Gudang Suku Cadang Kendaraan, tugas besar RPL Kelompok Waterfall.
Dibuat dengan Laravel 13, MySQL/MariaDB, dan Bootstrap 5.3. Tidak memerlukan Node.js.

## Fitur

| Use case | Peran | Halaman |
| --- | --- | --- |
| UC-01 Kelola Barang Masuk | Admin Gudang | Barang Masuk, Bukti Penerimaan Barang |
| UC-02 Kelola Barang Keluar | Bagian Penjualan | Barang Keluar |
| UC-03 Pantau Stok Barang | Admin Gudang | Daftar Barang |
| UC-04 Laporan Stok dan Mutasi | Kepala Gudang | Laporan, cetak A4 |
| UC-05 Login | Semua peran | Login, logout |
| UC-06 Pantau Stok Minimum | Dipakai UC-02, UC-03, dan UC-04 | – |

## Kebutuhan

- PHP 8.3 atau lebih baru dengan ekstensi `pdo_mysql` dan `mbstring`. Periksa dengan `php -v`; XAMPP yang masih memakai PHP 8.2 tidak dapat menjalankan Laravel 13.
- Composer 2
- MySQL 8 atau MariaDB 10.4 ke atas

## Instalasi

1. Buat dua basis data. `inventrack_testing` hanya dipakai saat pengujian.

   ```sql
   CREATE DATABASE inventrack;
   CREATE DATABASE inventrack_testing;
   ```

2. Jalankan dari folder `inventrack`:

   ```bash
   composer install
   cp .env.example .env
   php artisan key:generate
   php artisan migrate:fresh --seed
   php artisan serve
   ```

   Pada Command Prompt Windows, ganti `cp` dengan `copy`. Bila username atau password MySQL bukan `root` tanpa password, ubah `DB_USERNAME` dan `DB_PASSWORD` di `.env` sebelum `migrate`.

3. Buka <http://127.0.0.1:8000>.

`migrate:fresh` menghapus seluruh isi basis data `inventrack`. Jalankan hanya untuk pemasangan awal atau mengulang data contoh.

Aplikasi juga dapat dibuka lewat Apache di <http://localhost/inventrack/> dengan meletakkan folder ini di `htdocs`, selama Apache memakai PHP 8.3 ke atas.

## Akun contoh

| Username | Password | Peran |
| --- | --- | --- |
| `admin` | `admin123` | Admin Gudang |
| `penjualan` | `penjualan123` | Bagian Penjualan |
| `kepala` | `kepala123` | Kepala Gudang |

## FIFO dan kedaluwarsa

Setiap penerimaan disimpan sebagai satu batch. Barang keluar mengambil batch dengan urutan berikut:

1. tanggal kedaluwarsa paling dekat;
2. tanggal masuk paling lama;
3. nomor batch paling kecil.

| | Barang dengan kedaluwarsa | Barang tanpa kedaluwarsa |
| --- | --- | --- |
| Contoh | Oli mesin, oli gardan, minyak rem | Filter, busi, kampas rem, rantai |
| Saat masuk | Tanggal kedaluwarsa wajib diisi dan harus setelah hari ini | Isian tanggal kedaluwarsa dinonaktifkan |
| Saat keluar | Kedaluwarsa terdekat lebih dulu; bila sama, yang masuk lebih dulu | FIFO murni: yang masuk lebih dulu |
| Peringatan | Mulai 30 hari sebelum kedaluwarsa | – |

Batch masih boleh keluar pada hari kedaluwarsanya. Mulai hari berikutnya batch itu tidak dikeluarkan dan tidak dihitung sebagai stok tersedia, tetapi tetap tercatat di Daftar Barang dan Laporan karena fisiknya masih ada di gudang.

Jenis barang ditentukan oleh kolom `punya_kedaluwarsa` pada tabel `data_barang`.

## Aturan bisnis

| ID | Aturan | Letak di program |
| --- | --- | --- |
| BR-01 | Kode barang unik | Primary key `data_barang` |
| BR-02 | Barang harus terdaftar | `validasiPenerimaan()`, `validasiPermintaan()`, foreign key |
| BR-03 | Jumlah berupa bilangan bulat lebih dari nol | `validasiPenerimaan()`, `validasiPermintaan()`, CHECK |
| BR-04 | Tanggal tidak melebihi hari ini | `validasiPenerimaan()`, `validasiPermintaan()` |
| BR-05 | Hanya barang yang hasil pemeriksaannya sesuai yang dicatat | `prosesPenerimaan()` |
| BR-06 | Jumlah keluar tidak melebihi stok; stok tidak negatif | `prosesPermintaan()`, `kunciStok()`, CHECK |
| BR-07 | Stok berubah otomatis bersama transaksinya | Transaksi basis data di `MasukController` dan `KeluarController` |
| BR-08 | Status Habis, Perlu Restok, atau Aman menurut stok minimum | `StokMinimumController` |
| BR-09 | Data transaksi wajib lengkap | `validasiPenerimaan()`, `validasiPermintaan()` |
| BR-10 | Setiap peran hanya membuka halamannya sendiri | Middleware `EnsurePeran`, `routes/web.php` |
| BR-11 | Tanggal awal laporan tidak melebihi tanggal akhir | `validasiPeriode()` |
| BR-12 | Barang keluar mengikuti urutan FIFO/kedaluwarsa di atas | `alokasikanBatch()`, `BatchStok::kunciBatchLayak()` |
| BR-13 | Tanggal kedaluwarsa wajib untuk barang berkedaluwarsa dan ditolak untuk barang lainnya | `validasiPenerimaan()` |
| BR-14 | Batch kedaluwarsa tidak dikeluarkan dan tidak dihitung sebagai stok tersedia | `kunciBatchLayak()`, `stok_layak` |

## Struktur program

Susunannya mengikuti pola Boundary–Control–Entity pada Class Diagram.

```text
app/Boundaries          FormMasuk, FormKeluar, HalamanStok, HalamanLaporan, HalamanLogin
app/Http/Controllers    MasukController, KeluarController, StokController,
                        StokMinimumController, LaporanController, AuthController
app/Models              DataBarang, BarangMasuk, BarangKeluar, AkunPengguna,
                        BatchStok, PemakaianBatch
app/Enums               StatusStok, Peran
database/migrations     Struktur tabel beserta CHECK dan foreign key
database/seeders        Akun dan data barang contoh
resources/views         Tampilan
public/assets           Bootstrap, CSS, JavaScript, dan logo
tests                   Pengujian black box, white box, dan kesesuaian diagram
```

Alur setiap permintaan sama dengan Sequence Diagram: aktor → boundary → control → entity → control → boundary.

## Tambahan terhadap rancangan awal

FIFO dan kedaluwarsa belum ada pada diagram di laporan. Bagian berikut perlu ditambahkan ke diagram:

| Diagram | Tambahan |
| --- | --- |
| Class Diagram | Entity `BatchStok` (`simpanBatch`, `kunciBatchLayak`, `kurangiSisa`, `ambilPeringatanKedaluwarsa`) dan `PemakaianBatch` (`simpanPemakaian`); atribut `punya_kedaluwarsa` pada `DataBarang`; operasi `alokasikanBatch()` pada `KeluarController` |
| Class Diagram | `ambilRiwayat()` pada `BarangMasuk` dan `BarangKeluar`; `logout()` pada `HalamanLogin` dan `akhiriSesi()` pada `AuthController`; parameter `riwayat` pada `tampilkanForm()` |
| ERD dan basis data | Tabel `batch_stok` dan `pemakaian_batch`; kolom `data_barang.punya_kedaluwarsa` |
| Sequence UC-01 | `kunciStok(kode)` sebelum `simpanTransaksi(data)`, lalu `simpanBatch(noTransaksi, data)` sebelum `tambahStok()` |
| Sequence UC-02 | `alokasikanBatch()` di antara `simpanTransaksi(data)` dan `kurangiStok()` |

Ke-15 kelas, 2 enumerasi, dan 79 operasi pada Class Diagram semula tetap ada seluruhnya dan diperiksa otomatis oleh `tests/Unit/KesesuaianClassDiagramTest.php`.

## Pengujian

```bash
php artisan test
```

Pengujian memakai basis data `inventrack_testing`, sehingga data aplikasi tidak berubah. Bila akun MySQL bukan `root` tanpa password, sesuaikan juga `phpunit.xml`. Hasil lengkapnya ada di [docs/PENGUJIAN.md](docs/PENGUJIAN.md).
