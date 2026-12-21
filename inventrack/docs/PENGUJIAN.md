# Hasil pengujian inventrack

Dijalankan pada 21 Desember 2026.

| Jenis | Lingkup | Hasil |
| --- | --- | --- |
| Black box | 55 skenario (T-01 s.d. T-55) dan 6 pemeriksaan keamanan sesi, lewat HTTP pada Apache | 61 dari 61 lulus |
| White box | 9 unit, 39 jalur dasar yang dapat dijalankan, ditambah pelepasan kunci baris (WB-40) | 40 dari 40 lulus |
| Seluruh pengujian otomatis | `php artisan test` | 274 test, 824 pemeriksaan, semuanya lulus |
| Cakupan baris (statement coverage) | Folder `app/` | 100% |
| Kesesuaian Class Diagram | 15 kelas, 2 enumerasi, 79 operasi | Sesuai seluruhnya |

**Lingkungan:** Apache 2.4.58 dengan PHP 8.3.6, MariaDB 10.11.14, Laravel 13.48. Pengujian otomatis juga lulus di PHP 8.4.29. MySQL 8 dan Windows belum diuji langsung.

T-01 s.d. T-41 sama dengan skenario pada laporan; masukannya disesuaikan dengan alamat halaman Laravel. T-42 s.d. T-55 ditambahkan untuk FIFO, kedaluwarsa, dan penerimaan bersamaan. Untuk mengulang, jalankan `php artisan test`.

## 1. Black box

D1 = `data_barang`, D2 = `barang_masuk`, D3 = `barang_keluar`. Angka D2 dan D3 menunjukkan jumlah baris sebelum → sesudah.

| ID | UC | Teknik | Skenario | Masukan | Hasil yang diharapkan | Hasil aktual | Status |
| --- | --- | --- | --- | --- | --- | --- | --- |
| T-01 | UC-03 | Skenario use case | Menampilkan daftar stok | Admin Gudang membuka Daftar Barang | 11 barang; ringkasan 11 jenis, 4 perlu restok, 1 habis | 11 barang; ringkasan 11/4/1 | Lulus |
| T-02 | UC-03 | Skenario use case | Filter Perlu Restok | Status = Perlu Restok | Hanya barang dengan stok ≤ minimum | 4 barang tampil | Lulus |
| T-03 | UC-03 | EP | Pencarian tanpa hasil (Alt 7a) | ZZZ-TIDAK-ADA | Pesan tidak ada barang yang sesuai | pesan "Tidak ada barang yang sesuai pencarian." | Lulus |
| T-04 | UC-01 | Skenario use case | Penerimaan valid | PLM-002, jumlah 10, kedaluwarsa setahun lagi, Sesuai | D2 +1; stok +10; tautan cetak bukti | D2 0→1; stok 15→25; tautan cetak bukti: ya | Lulus |
| T-05 | UC-01 | Decision table | Hasil pemeriksaan tidak sesuai (Alt 7a) | FLT-001, jumlah 5, Tidak Sesuai | Ditolak; D1 dan D2 tetap | D2 1→1; stok 25→25; "Penerimaan ditolak karena hasil pemeriksaan tidak sesuai." | Lulus |
| T-06 | UC-01 | BVA | Jumlah 0 (Exc 6a) | FLT-001, jumlah 0 | Pesan validasi; D2 tetap | "Jumlah harus lebih dari nol."; D2 1→1 | Lulus |
| T-07 | UC-01 | EP | Kode barang tidak terdaftar (Exc 6a) | XXX-999 | Pesan validasi; D2 tetap | "Barang tidak terdaftar di data barang."; D2 1→1 | Lulus |
| T-08 | UC-02 | Skenario use case | Permintaan disetujui | KLS-001, jumlah 5 (stok 60) | D3 +1; stok 55; nama peminta = nama akun | D3 0→1; stok 60→55; nama peminta tersimpan: Budi Santoso | Lulus |
| T-09 | UC-02 | Skenario use case | Stok tidak mencukupi (Alt 5a) | TRM-002, jumlah 7 (stok 4) | Ditolak dengan keterangan stok; D1 dan D3 tetap | D3 1→1; stok 4→4; "Ditolak: stok tidak cukup. Diminta 7, stok tersedia 4. Stok tidak berubah." | Lulus |
| T-10 | UC-02 | EP | Jumlah negatif (Exc 4a) | KLS-001, jumlah -2 | Pesan validasi; D3 tetap | "Jumlah harus lebih dari nol."; D3 1→1 | Lulus |
| T-11 | UC-02 | EP | Tanggal melebihi hari ini (Exc 4a) | 2099-01-01 | Pesan validasi; D3 tetap | "Tanggal tidak boleh melebihi hari ini."; D3 1→1 | Lulus |
| T-12 | UC-02 | Error guessing | Stok negatif langsung di basis data | UPDATE jumlah_stok = -1 | Ditolak CHECK constraint | ditolak oleh chk_data_barang_jumlah_stok; stok 55→55 | Lulus |
| T-13 | UC-03 | Error guessing | Koneksi basis data gagal (Exc 2a) | DB_PORT salah pada .env | HTTP 500; pesan koneksi gagal; data tidak tampil | HTTP 500; halaman "Sistem tidak dapat terhubung ke database"; data tidak tampil: ya | Lulus |
| T-14 | UC-05 | Skenario use case | Login Admin Gudang | Akun admin | Ke Daftar Barang; menu sesuai peran | diarahkan ke /stok; menu: Daftar Barang, Barang Masuk; "Selamat datang, Andi Pratama (Admin Gudang)." | Lulus |
| T-15 | UC-05 | Skenario use case | Login Bagian Penjualan dan Kepala Gudang | Kedua akun | Ke halaman dan menu masing-masing | Penjualan → /barang-keluar [Permintaan Barang Keluar]; Kepala → /laporan [Laporan Stok & Mutasi] | Lulus |
| T-16 | UC-05 | EP | Kredensial tidak valid (Exc 5a, 7a) | Password salah; username tidak terdaftar | Pesan yang sama; tidak ada sesi | password salah dan username tak terdaftar: "Login gagal. Username atau password tidak valid."; setelahnya /stok → /login | Lulus |
| T-17 | UC-05 | State transition | Akses tanpa login | /barang-masuk tanpa sesi | Diarahkan ke login dengan pesan | /barang-masuk → /login; "Silakan login terlebih dahulu." | Lulus |
| T-18 | UC-05 | Decision table | Akses di luar peran | 5 kombinasi terlarang; login saat sesi aktif | Diarahkan ke beranda peran | Penjualan: /barang-masuk → /barang-keluar; Admin: /barang-keluar → /stok; Admin: /laporan → /stok; Kepala: /barang-masuk/1/bukti → /laporan; Penjualan: /stok → /barang-keluar; Admin sudah login: /login → /stok; pesan "Akses ditolak …" tampil | Lulus |
| T-19 | UC-05 | Decision table | Kirim formulir di luar peran | Kepala Gudang POST barang masuk | Ditolak; D2 tetap | Kepala Gudang POST /barang-masuk → /laporan; D2 1→1 | Lulus |
| T-20 | UC-05 | State transition | Logout | POST logout dengan token | Sesi berakhir; halaman lain kembali ke login | "Anda telah logout." → /login; /barang-masuk kemudian → /login | Lulus |
| T-21 | UC-01 | Skenario use case | Cetak bukti penerimaan | Transaksi No. 1; nomor 99999 | BPB lengkap; nomor tidak ada diberi pesan | BPB-20261221-00001 memuat tanggal, pemasok, surat jalan, barang, jumlah: ya; nomor 99999 → "Transaksi barang masuk tidak ditemukan." | Lulus |
| T-22 | UC-04 | Skenario use case | Laporan stok dan mutasi | Awal bulan s.d. hari ini | Total = jumlah D2/D3; restok = stok ≤ minimum | periode 2026-12-01 s.d. 2026-12-21: jenis 11, masuk 10, keluar 5, restok 3 (D2=10, D3=5, D1 restok=3) | Lulus |
| T-23 | UC-04 | EP | Periode terbalik (Exc 4a) | 30-11-2026 s.d. 01-11-2026 | Pesan periode; laporan tidak disusun | "Periode tidak valid: tanggal akhir harus sama dengan atau setelah tanggal awal."; laporan disusun: tidak | Lulus |
| T-24 | UC-04 | EP | Periode tanpa transaksi (Alt 6a) | 01-01-2020 s.d. 31-01-2020 | Keterangan tanpa transaksi; mutasi 0 | pesan tanpa transaksi: ya; masuk 0, keluar 0 | Lulus |
| T-25 | UC-04 | Decision table | Tidak ada barang di batas minimum (Alt 7a) | Semua stok di atas minimum | Keterangan tidak ada barang perlu restok | pesan "Tidak ada barang yang mencapai batas stok minimum." | Lulus |
| T-26 | UC-02 | Error guessing | Permintaan bersamaan | 5 paralel × 5 unit, TRM-001 stok 12, 10 putaran | Setiap putaran 2 disetujui, 3 ditolak, sisa 2 | P1:2/3/sisa 2; P2:2/3/sisa 2; P3:2/3/sisa 2; P4:2/3/sisa 2; P5:2/3/sisa 2; P6:2/3/sisa 2; P7:2/3/sisa 2; P8:2/3/sisa 2; P9:2/3/sisa 2; P10:2/3/sisa 2 | Lulus |
| T-27 | UC-01/02 | Error guessing | Token CSRF tidak valid | Token dimanipulasi | Ditolak; D2 dan D3 tetap | "Sesi formulir sudah tidak berlaku. Silakan isi ulang formulir."; D2 0→0; barang keluar: D3 0→0 | Lulus |
| T-28 | UC-02 | BVA | Jumlah = stok tersedia | SPN-001, jumlah 7 (stok 7) | Disetujui; stok 0; Habis | stok 7, minta 7: D3 0→1; stok → 0; status Habis | Lulus |
| T-29 | UC-02 | BVA | Jumlah = stok + 1 | KLS-002, jumlah 10 (stok 9) | Ditolak; stok tetap | stok 9, minta 10: ditolak; D3 1→1; stok tetap 9 | Lulus |
| T-30 | UC-01 | BVA | Jumlah 1 dan 0 | REM-002 | 1 tersimpan; 0 ditolak | jumlah 1 → tersimpan, stok 0→1; jumlah 0 → "Jumlah harus lebih dari nol." | Lulus |
| T-31 | UC-01 | EP | Bukan bilangan bulat | 2.5; abc; 1e3 | Pesan validasi; D2 tetap | "Jumlah harus berupa bilangan bulat." untuk ketiga nilai: ya; D2 1→1 | Lulus |
| T-32 | UC-02 | BVA | Tanggal hari ini dan besok | Hari ini; hari ini + 1 | Hari ini tersimpan; besok ditolak | 2026-12-22 → ditolak; 2026-12-21 → tersimpan | Lulus |
| T-33 | UC-04 | BVA | Periode satu hari | Awal = akhir = hari ini | Laporan disusun; total = D2/D3 hari itu | laporan 2026-12-21 s.d. 2026-12-21 disusun; masuk 10 (D2=10), keluar 5 (D3=5) | Lulus |
| T-34 | UC-06 | Decision table | Status stok pada batas | 0; minimum; minimum + 1 | Habis; Perlu Restok; Aman | stok 0 → Habis; stok = minimum → Perlu Restok; minimum + 1 → Aman | Lulus |
| T-35 | UC-05 | State transition | Batas percobaan login (Exc 6a, 7b) | 5 kali salah; benar saat terkunci; masa kunci habis | Terkunci 15 menit; lalu login berhasil | gagal ke-1–4 biasa, ke-5 terkunci 15 menit; password benar saat terkunci ditolak; setelah masa kunci → /laporan, hitungan 0/NULL | Lulus |
| T-36 | UC-02 | Error guessing | Nama peminta mengikuti akun | nama_peminta = Nama Lain | Tersimpan nama akun | isian formulir read-only: ya; kiriman 'Nama Lain' → tersimpan 'Budi Santoso' | Lulus |
| T-37 | UC-05 | Error guessing | Halaman login tanpa akun demo | Buka /login | Tidak ada username maupun password contoh | tidak ada kotak akun demo maupun password | Lulus |
| T-38 | Deploy | Error guessing | Berkas sensitif tidak dapat diunduh | GET .env, kode, log, konfigurasi | Tidak ada yang dilayani | .env → 404; README.md → 404; composer.json → 404; app/Models/AkunPengguna.php → 404; config/database.php → 404; database/seeders/AkunPenggunaSeeder.php → 404; storage/logs/laravel.log → 404; .gitignore → 404; vendor/autoload.php → 404 | Lulus |
| T-39 | UC-01 | BVA | Nama pemasok 101 karakter | 101 karakter | Pesan validasi; D2 tetap | "Nama pemasok maksimal 100 karakter."; D2 1→1 | Lulus |
| T-40 | UC-01 | Error guessing | Skrip pada nama pemasok (XSS) | `<script>alert(1)</script>` | Tampil sebagai teks; skrip tidak berjalan | tersimpan apa adanya di D2: ya; tampil ter-escape: ya; skrip mentah di halaman: tidak | Lulus |
| T-41 | UC-03 | Error guessing | SQL injection di pencarian | `' OR '1'='1` | 0 barang; tanpa galat SQL | hasil 0 barang; pesan "Tidak ada barang yang sesuai pencarian."; HTTP 200 | Lulus |
| T-42 | UC-02 | Decision table | FIFO barang tanpa kedaluwarsa | 3 batch @10: masuk 5, 30, dan 20 hari lalu; minta 25 | Batch terlama habis lebih dulu | minta 25 → 10 dari batch lama, 10 dari batch tengah, 5 dari batch baru | Lulus |
| T-43 | UC-02 | Decision table | FIFO dengan tanggal masuk sama | 2 batch @10; minta 12 | Nomor batch terkecil lebih dulu | minta 12 → 10 dari batch pertama, 2 dari batch kedua | Lulus |
| T-44 | UC-02 | Decision table | Kedaluwarsa terdekat keluar lebih dulu | A: masuk 30 hari lalu, sisa 300 hari; B: masuk 5 hari lalu, sisa 60 hari; minta 12 | B habis dulu, lalu A | minta 12 → 10 dari batch B (kedaluwarsa dulu), 2 dari batch A (masuk dulu) | Lulus |
| T-45 | UC-02 | Decision table | Tanggal kedaluwarsa sama | Sama-sama sisa 90 hari; minta 11 | Kembali ke FIFO: yang masuk dulu | minta 11 → 10 dari batch lama, 1 dari batch baru | Lulus |
| T-46 | UC-02 | Decision table | Batch kedaluwarsa tidak dikeluarkan | 10 kedaluwarsa kemarin + 10 layak; minta 11, lalu 10 | 11 ditolak; 10 disetujui dari batch layak | minta 11 → "Diminta 11, stok tersedia 10."; minta 10 → 10 dari batch layak; batch kedaluwarsa tetap 10 | Lulus |
| T-47 | UC-02 | BVA | Batas hari kedaluwarsa | Kedaluwarsa hari ini; kemarin | Hari ini boleh; kemarin tidak | kedaluwarsa hari ini → disetujui; kemarin → ditolak, stok tersedia 0 | Lulus |
| T-48 | UC-01 | EP | Tanggal kedaluwarsa tidak valid | REM-002: kosong; 31-12-2030; 2030-02-30 | Pesan validasi; D2 tetap | kosong → "Tanggal kedaluwarsa wajib diisi untuk barang ini."; format salah dan tanggal mustahil → "Format tanggal kedaluwarsa tidak valid."; D2 2→2 | Lulus |
| T-49 | UC-01 | BVA | Kedaluwarsa hari ini dan besok saat diterima | Hari ini; besok | Hari ini ditolak; besok tersimpan | 2026-12-21 → "Barang kedaluwarsa tidak boleh diterima."; 2026-12-22 → tersimpan | Lulus |
| T-50 | UC-01 | Decision table | Barang tanpa kedaluwarsa | FLT-001 dengan dan tanpa tanggal | Dengan tanggal ditolak; tanpa tanggal tersimpan | tanggal dipaksakan → "Barang ini tidak memiliki tanggal kedaluwarsa."; tanpa tanggal → tersimpan, tanggal_kedaluwarsa NULL | Lulus |
| T-51 | UC-06 | Decision table | Status dihitung dari stok layak | 50 kedaluwarsa + 3 layak, minimum 5 | Tampil 3; Perlu Restok | stok fisik 53, layak 3, minimum 5 → tampil 3 pcs (+50 kedaluwarsa), status Perlu Restok | Lulus |
| T-52 | UC-03 | BVA | Peringatan kedaluwarsa | Sisa 31, 30, 0, dan -1 hari | Peringatan mulai 30 hari | 31 hari lagi → tidak; 30 hari lagi → ya; hari ini → ya; sudah lewat → ya | Lulus |
| T-53 | UC-01 | Skenario use case | Kedaluwarsa pada bukti penerimaan | REM-002 dan FLT-001 | Tanggal tercantum; atau Tanpa kedaluwarsa | bukti REM-002 memuat 17-05-2031; bukti FLT-001 memuat "Tanpa kedaluwarsa" | Lulus |
| T-54 | UC-01/02 | Error guessing | Stok selalu sama dengan isi batch | 7 transaksi masuk dan keluar | Tidak ada selisih | setelah 7 transaksi, barang yang jumlah_stok ≠ total isi batch: 0 | Lulus |
| T-55 | UC-01 | Error guessing | Penerimaan bersamaan | 100 permintaan, 5 paralel, FLT-001 | Semua tersimpan tanpa deadlock | 100 permintaan (5 paralel × 20): berhasil 100, gagal 0; D2 0→100; stok 25→125 | Lulus |

### Ringkasan

| Teknik | Jumlah | Lulus |
| --- | --- | --- |
| BVA | 10 | 10 |
| Decision table | 12 | 12 |
| EP | 9 | 9 |
| Error guessing | 11 | 11 |
| Skenario use case | 10 | 10 |
| State transition | 3 | 3 |
| **Total** | **55** | **55** |

| Use case | Jumlah | Lulus |
| --- | --- | --- |
| Deploy | 1 | 1 |
| UC-01 | 14 | 14 |
| UC-01/02 | 2 | 2 |
| UC-02 | 16 | 16 |
| UC-03 | 6 | 6 |
| UC-04 | 5 | 5 |
| UC-05 | 9 | 9 |
| UC-06 | 2 | 2 |
| **Total** | **55** | **55** |

### Keamanan sesi

| ID | Pemeriksaan | Hasil aktual | Status |
| --- | --- | --- | --- |
| S-1 | Atribut cookie sesi | HttpOnly; SameSite=Lax | Lulus |
| S-2 | ID sesi diganti saat login | ID sesi sebelum ≠ sesudah login | Lulus |
| S-3 | CSRF pada formulir login | token palsu → /login; "Sesi formulir sudah tidak berlaku. Silakan coba login lagi."; sesi dibuat: tidak | Lulus |
| S-4 | Logout lewat GET ditolak | GET /logout → HTTP 405; sesi tetap aktif: ya | Lulus |
| S-5 | Pembatasan percobaan login untuk username acak | percobaan ke-11 dalam satu menit ditolak: "Terlalu banyak percobaan login. Coba lagi dalam 59 detik." | Lulus |
| S-6 | Password disimpan sebagai hash | password_hash berawalan $2y$ (bcrypt) | Lulus |

## 2. White box

Metode: basis path testing. V(G) dihitung dengan dua rumus, E − N + 2 dan P + 1, dan hasilnya sama untuk setiap unit. Kondisi majemuk (`&&`, `||`) dipecah menjadi satu node per operand.

| Unit | Operasi | N | E | P | V(G) | Jalur diuji |
| --- | --- | --- | --- | --- | --- | --- |
| U1 | `StokMinimumController::tentukanStatus()` | 6 | 7 | 2 | 3 | 3 |
| U2 | `StokController::ambilDataStok()` | 8 | 10 | 3 | 4 | 3 |
| U3 | `MasukController::validasiPenerimaan()` | 9 | 12 | 4 | 5 | 4 |
| U4 | `MasukController::prosesPenerimaan()` | 10 | 13 | 4 | 5 | 5 |
| U5 | `KeluarController::prosesPermintaan()` | 10 | 13 | 4 | 5 | 5 |
| U6 | `KeluarController::alokasikanBatch()` | 8 | 10 | 3 | 4 | 4 |
| U7 | `AuthController::autentikasi()` | 12 | 16 | 5 | 6 | 6 |
| U8 | `LaporanController::validasiPeriode()` | 4 | 5 | 2 | 3 | 3 |
| U9 | `LaporanController::buatLaporan()` | 13 | 17 | 5 | 6 | 6 |
| | **Total** | | | | **41** | **39** |

Dua jalur tidak dapat dijalankan:

- U2 `1-3-5-7-8`: daftar kosong sudah ditangani di node 3, sehingga perulangan selalu berjalan minimal sekali.
- U3 `1-3-5-6-9`: barang yang terdaftar pasti memiliki kode, sehingga node 6 selalu benar.

### U1 `StokMinimumController::tentukanStatus()`

| Node | Isi |
| --- | --- |
| 1 (P) | stok = 0? |
| 2 | Habis |
| 3 (P) | stok ≤ minimum? |
| 4 | Perlu Restok |
| 5 | Aman |
| 6 | akhir |

Edge: 1→2, 1→3, 2→6, 3→4, 3→5, 4→6, 5→6

| ID | Jalur | Masukan | Hasil | Status |
| --- | --- | --- | --- | --- |
| WB-01 | 1-2-6 | Stok 0, minimum 8 | Habis | Lulus |
| WB-02 | 1-3-4-6 | Stok 15, minimum 15 | Perlu Restok | Lulus |
| WB-03 | 1-3-5-6 | Stok 16, minimum 15 | Aman | Lulus |

### U2 `StokController::ambilDataStok()`

| Node | Isi |
| --- | --- |
| 1 (P) | ambil data; gagal? |
| 2 | tampilkanKoneksiGagal() |
| 3 (P) | hasil kosong? |
| 4 | tampilkanTidakDitemukan() |
| 5 (P) | masih ada barang? |
| 6 | cekStatusStok() |
| 7 | tampilkanStok() |
| 8 | akhir |

Edge: 1→2, 1→3, 2→8, 3→4, 3→5, 4→8, 5→6, 5→7, 6→5, 7→8

| ID | Jalur | Masukan | Hasil | Status |
| --- | --- | --- | --- | --- |
| WB-04 | 1-2-8 | Basis data gagal diakses | Pesan koneksi gagal | Lulus |
| WB-05 | 1-3-4-8 | Kata kunci tanpa hasil | Pesan tidak ditemukan | Lulus |
| WB-06 | 1-3-5-6-5-7-8 | Kata kunci REM-002 | 1 barang, status Habis | Lulus |

### U3 `MasukController::validasiPenerimaan()`

| Node | Isi |
| --- | --- |
| 1 (P) | kode tidak terdaftar? |
| 2 | tanpa aturan kedaluwarsa |
| 3 (P) | barang berkedaluwarsa? |
| 4 | tanggal wajib dan setelah hari ini |
| 5 | tanggal ditolak |
| 6 (P) | validasi isian; kode terisi? |
| 7 (P) | kode tidak terdaftar? |
| 8 | tambah pesan kode |
| 9 | kembalikan hasil |

Edge: 1→2, 1→3, 2→6, 3→4, 3→5, 4→6, 5→6, 6→7, 6→9, 7→8, 7→9, 8→9

| ID | Jalur | Masukan | Hasil | Status |
| --- | --- | --- | --- | --- |
| WB-07 | 1-3-4-6-7-9 | REM-002, kedaluwarsa 2099-01-01 | Valid | Lulus |
| WB-08 | 1-3-5-6-7-9 | FLT-001 tanpa tanggal kedaluwarsa | Valid | Lulus |
| WB-09 | 1-2-6-9 | Kode kosong | Tidak valid; pesan pada kode barang | Lulus |
| WB-10 | 1-2-6-7-8-9 | Kode XXX-999 | Tidak valid; pesan pada kode barang | Lulus |

### U4 `MasukController::prosesPenerimaan()`

| Node | Isi |
| --- | --- |
| 1 (P) | data tidak valid? |
| 2 | tampilkanPesanValidasi() |
| 3 (P) | pemeriksaan tidak sesuai? |
| 4 | tampilkanPenolakan() |
| 5 (P) | kunciStok(), simpanTransaksi(), simpanBatch(); gagal? |
| 6 (P) | tambahStok() gagal? |
| 7 | lempar exception |
| 8 | commit; tampilkanBerhasil() |
| 9 | rollback; tampilkanPesanGagal() |
| 10 | akhir |

Edge: 1→2, 1→3, 2→10, 3→4, 3→5, 4→10, 5→6, 5→9, 6→7, 6→8, 7→9, 8→10, 9→10

| ID | Jalur | Masukan | Hasil | Status |
| --- | --- | --- | --- | --- |
| WB-11 | 1-2-10 | Jumlah -3 | Pesan validasi; D2 tetap | Lulus |
| WB-12 | 1-3-4-10 | Hasil Tidak Sesuai | Penolakan; D2 tetap | Lulus |
| WB-13 | 1-3-5-9-10 | simpanBatch() gagal setelah D2 tersimpan | Rollback; D2 0 baris, stok 25 | Lulus |
| WB-14 | 1-3-5-6-7-9-10 | tambahStok() gagal | Rollback; D2 0 baris, batch tetap | Lulus |
| WB-15 | 1-3-5-6-8-10 | Data valid, FLT-001 jumlah 10 | D2 1 baris; stok 35; batch 25 dan 10 | Lulus |

### U5 `KeluarController::prosesPermintaan()`

| Node | Isi |
| --- | --- |
| 1 (P) | data tidak valid? |
| 2 | tampilkanPesanValidasi() |
| 3 (P) | kunciStok(); gagal? |
| 4 | rollback; tampilkanPesanGagal() |
| 5 (P) | jumlah > stok? |
| 6 | rollback; tampilkanDitolak() |
| 7 (P) | simpanTransaksi(), alokasikanBatch(), kurangiStok(), commit; gagal? |
| 8 | rollback; tampilkanPesanGagal() |
| 9 | cekStatusStok(); tampilkanDisetujui() |
| 10 | akhir |

Edge: 1→2, 1→3, 2→10, 3→4, 3→5, 4→10, 5→6, 5→7, 6→10, 7→8, 7→9, 8→10, 9→10

| ID | Jalur | Masukan | Hasil | Status |
| --- | --- | --- | --- | --- |
| WB-16 | 1-2-10 | Jumlah 0 | Pesan validasi; D3 tetap | Lulus |
| WB-17 | 1-3-4-10 | kunciStok() gagal | Rollback; pesan gagal | Lulus |
| WB-18 | 1-3-5-6-10 | TRM-002, jumlah 5 (stok 4) | Ditolak; stok tersedia 4 | Lulus |
| WB-19 | 1-3-5-7-8-10 | simpanPemakaian() gagal setelah D3 tersimpan | Rollback; D3 0 baris, stok 60, batch 20 dan 40 | Lulus |
| WB-20 | 1-3-5-7-9-10 | TRM-001, jumlah 8 (stok 12) | Disetujui; sisa 4; Perlu Restok | Lulus |

### U6 `KeluarController::alokasikanBatch()`

| Node | Isi |
| --- | --- |
| 1 | belum terpenuhi = jumlah |
| 2 (P) | masih ada batch? |
| 3 (P) | sudah terpenuhi? |
| 4 | hentikan perulangan |
| 5 | ambil dari batch; catat pemakaian |
| 6 (P) | masih kurang? |
| 7 | lempar exception |
| 8 | akhir |

Edge: 1→2, 2→3, 2→6, 3→4, 3→5, 4→6, 5→2, 6→7, 6→8, 7→8

| ID | Jalur | Masukan | Hasil | Status |
| --- | --- | --- | --- | --- |
| WB-21 | 1-2-6-7-8 | REM-002 tanpa batch, minta 1 | Exception | Lulus |
| WB-22 | 1-2-3-5-2-6-8 | 1 batch isi 12, minta 12 | Sisa 0 | Lulus |
| WB-23 | 1-2-3-5-2-3-4-6-8 | Batch 20 dan 40, minta 20 | Sisa 0 dan 40 | Lulus |
| WB-24 | 1-2-3-5-2-6-7-8 | 1 batch isi 12, minta 13 | Exception | Lulus |

### U7 `AuthController::autentikasi()`

| Node | Isi |
| --- | --- |
| 1 (P) | kredensial kosong? |
| 2 | tampilkanPesanGagal() |
| 3 (P) | akun tidak ada? |
| 4 | tampilkanPesanGagal() |
| 5 (P) | masih terkunci? |
| 6 | tampilkanAkunTerkunci() |
| 7 (P) | password salah? |
| 8 (P) | gagal ≥ 5 kali? |
| 9 | kunciAkun(); tampilkanAkunTerkunci() |
| 10 | tampilkanPesanGagal() |
| 11 | resetPercobaanGagal(); buatSesi(); tampilkanMenu() |
| 12 | akhir |

Edge: 1→2, 1→3, 2→12, 3→4, 3→5, 4→12, 5→6, 5→7, 6→12, 7→8, 7→11, 8→9, 8→10, 9→12, 10→12, 11→12

| ID | Jalur | Masukan | Hasil | Status |
| --- | --- | --- | --- | --- |
| WB-25 | 1-2-12 | Username atau password kosong | Login gagal | Lulus |
| WB-26 | 1-3-4-12 | Username tidak ada | Login gagal | Lulus |
| WB-27 | 1-3-5-6-12 | Akun terkunci 10 menit lagi | Pesan terkunci 10 menit | Lulus |
| WB-28 | 1-3-5-7-8-10-12 | Kegagalan pertama | Login gagal; hitungan 1 | Lulus |
| WB-29 | 1-3-5-7-8-9-12 | Kegagalan kelima | Terkunci 15 menit | Lulus |
| WB-30 | 1-3-5-7-11-12 | Password benar setelah 3 kali gagal | Menu sesuai peran; hitungan 0 | Lulus |

### U8 `LaporanController::validasiPeriode()`

| Node | Isi |
| --- | --- |
| 1 (P) | validasi format; tanpa pesan? |
| 2 (P) | awal > akhir? |
| 3 | tambah pesan periode |
| 4 | kembalikan hasil |

Edge: 1→2, 1→4, 2→3, 2→4, 3→4

| ID | Jalur | Masukan | Hasil | Status |
| --- | --- | --- | --- | --- |
| WB-31 | 1-4 | 2026-12-01 s.d. 2026-13-01 | Tidak valid | Lulus |
| WB-32 | 1-2-4 | 2026-12-01 s.d. 2026-12-10 | Valid | Lulus |
| WB-33 | 1-2-3-4 | 2026-12-10 s.d. 2026-12-01 | Tidak valid | Lulus |

### U9 `LaporanController::buatLaporan()`

| Node | Isi |
| --- | --- |
| 1 (P) | periode tidak valid? |
| 2 | tampilkanPesanPeriode() |
| 3 (P) | ambil data; ada barang masuk? |
| 4 (P) | ada barang keluar? |
| 5 | hitungMutasi() |
| 6 | tetapkanMutasiNol() |
| 7 (P) | masih ada barang? |
| 8 | cekStatusStok() |
| 9 (P) | ada yang perlu restok? |
| 10 | susunDaftarRestok() |
| 11 | tetapkanDaftarRestokKosong() |
| 12 | tampilkanLaporan() |
| 13 | akhir |

Edge: 1→2, 1→3, 2→13, 3→4, 3→5, 4→5, 4→6, 5→7, 6→7, 7→8, 7→9, 8→7, 9→10, 9→11, 10→12, 11→12, 12→13

| ID | Jalur | Masukan | Hasil | Status |
| --- | --- | --- | --- | --- |
| WB-34 | 1-2-13 | Periode terbalik | Pesan periode | Lulus |
| WB-35 | 1-3-5-7-8-7-9-10-12-13 | Ada barang masuk | Masuk 7, keluar 0; 4 perlu restok | Lulus |
| WB-36 | 1-3-4-5-7-8-7-9-10-12-13 | Hanya barang keluar | Masuk 0, keluar 2 | Lulus |
| WB-37 | 1-3-4-6-7-8-7-9-10-12-13 | Tanpa transaksi | Mutasi nol; daftar restok terisi | Lulus |
| WB-38 | 1-3-4-6-7-8-7-9-11-12-13 | Tanpa transaksi, semua stok 100 | Mutasi nol; daftar restok kosong | Lulus |
| WB-39 | 1-3-4-6-7-9-11-12-13 | Tanpa barang | Laporan kosong | Lulus |

### Pelepasan kunci baris

WB-40: penyimpanan barang keluar digagalkan di tengah transaksi, lalu koneksi kedua mengunci baris barang yang sama. Koneksi kedua langsung berhasil dan stok tetap 60, sehingga rollback terbukti melepas kunci. **Lulus.**

## 3. Cakupan baris

Diukur dengan PCOV melalui `php artisan test --coverage`. Semua berkas di `app/` tercakup 100%.

## 4. Kesesuaian dengan diagram

| Yang diperiksa | Berkas pengujian |
| --- | --- |
| Nama kelas, operasi, visibilitas, parameter, dan tipe kembalian; referensi antar kelas; enumerasi | `tests/Unit/KesesuaianClassDiagramTest.php` |
| Boundary tidak mengakses basis data; entity tidak memakai control maupun boundary | `tests/Unit/KesesuaianClassDiagramTest.php` |
| Nama dan tipe kolom, CHECK, foreign key, dan unique | `tests/Feature/ModelBasisDataTest.php` |
