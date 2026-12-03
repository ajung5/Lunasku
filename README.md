# Lunasaku

Aplikasi Laravel untuk mencatat hutang online maupun offline, membentuk jadwal cicilan bulanan, dan menyimpan riwayat pembayaran pribadi. Versi **1.4.0** menggunakan Blade dan Tailwind CSS 4.1.18 yang dikompilasi lokal. Panduan pembaruan terbaru tersedia di [UPGRADE_v1.4.0.md](UPGRADE_v1.4.0.md). Untuk membangun ulang tampilan, gunakan Node.js 20+ lalu jalankan `npm ci && npm run build`.

## Jalankan di macOS atau Linux

Siapkan PHP CLI 8.3 atau lebih baru dalam seri PHP 8, Composer 2, serta ekstensi PDO SQLite, mbstring, DOM/XML, ctype, fileinfo, OpenSSL dan ekstensi standar Laravel. Jalankan perintah berikut dari folder hasil ekstraksi yang berisi file `artisan`.

```bash
cp -n .env.example .env && \
composer install && \
php artisan key:generate && \
touch database/database.sqlite && \
php artisan migrate --seed && \
php artisan lunasaku:admin && \
php artisan serve
```

Buka **http://127.0.0.1:8000** lalu masuk dengan email dan password yang Anda tentukan lewat terminal. Perintah di atas untuk instalasi baru. Pada instalasi yang sudah berjalan, pertahankan APP_KEY lama. Untuk menjalankan aplikasi kembali, gunakan `php artisan serve`. Composer memasang dependensi sesuai `composer.lock`. Aset frontend disajikan langsung dari `public/assets`.

## Alur penggunaan

1. Masuk sebagai Admin. Buka **Pengguna → Tambah pengguna**, isi nama dan email. Salin password sementara dari halaman hasil dan berikan secara pribadi kepada pemilik akun.
2. Masuk sebagai User. Ganti password sementara, buka **Tambah hutang**, pilih platform, masukkan plafond, nominal cicilan per bulan, tenor, dan jatuh tempo pertama. Kategori mengelompokkan tujuan penggunaan. Jenis menjelaskan fasilitas pembiayaan. Sumber membedakan Online dan Offline.
3. Cari hutang lewat **Master hutang**. Klik namanya, pilih **Catat bayar**, tentukan tanggal bayar aktual, lalu simpan. Cicilan yang selesai masuk ke tab **Riwayat pembayaran**. Master hutang yang sudah lunas tetap bisa dicari.
4. Untuk reset, Admin membuka **Pengguna → Reset password**, memeriksa nama penerima, lalu mengonfirmasi. Password sementara yang baru berlaku 24 jam. Password sebelumnya langsung diganti dan aplikasi menolak sesi lama pada permintaan berikutnya.
5. Untuk mencatat hutang yang sudah berjalan, isi tanggal awal sesuai kontrak dan catat pembayaran terdahulu menggunakan tanggal transaksi masing-masing.

| Fitur | Admin | User |
| --- | --- | --- |
| Dashboard | Jumlah akun User, kategori, dan jenis | Saldo pribadi, pembayaran, tagihan bulan ini, jatuh tempo, komposisi |
| Akun | Tambah User dan reset password User | Masuk dan mengganti password sementara |
| Referensi | Lihat dan tambah kategori atau jenis | Lihat dan pilih referensi |
| Hutang, jadwal, pembayaran | Rute ditolak | Data milik akun yang sedang masuk |

Akun Admin tambahan dibuat dari terminal server melalui `php artisan lunasaku:admin`. Seeder hanya menyiapkan referensi awal. Database awal kosong dari akun dan hutang pribadi.

## Aturan perhitungan

- Nominal berupa rupiah bulat. Saldo adalah jumlah cicilan yang masih terbuka. Satu pembayaran melunasi satu cicilan penuh. Total dihitung server dari nominal cicilan per bulan × tenor. Bunga/biaya = total − plafond; persentasenya terhadap plafond selama tenor, bukan suku bunga efektif tahunan.
- Cicilan baru bernilai seragam dalam rupiah bulat. Contoh plafond Rp500.000, cicilan Rp216.666 dan tenor 3 menghasilkan total Rp649.998 dan bunga/biaya Rp149.998. Jadwal lama tidak berubah; plafond lama tetap tidak diketahui dan nominal bulanan hanya diisi jika seluruh cicilan seragam.
- Jadwal mengikuti tanggal awal. Misalnya 31 Januari 2024 menghasilkan 29 Februari dan 31 Maret. Tahun tanpa 29 Februari menggunakan 28 Februari.
- Setiap master, cicilan, dan pembayaran menggunakan ULID. Relasi pembayaran dengan cicilan memiliki indeks unik. Pengiriman formulir yang sama berulang menghasilkan satu pembayaran.
- Pembayaran terakhir mengikuti tanggal transaksi terbaru. Jika tanggal transaksi sama, urutan ID pembayaran menjadi pembeda. Periode diambil dari jadwal cicilan yang dibayar. Pembayaran pada 29 November untuk cicilan 5 Desember menampilkan tanggal bayar 29 November dan periode Desember.
- Tagihan bulan ini menjumlahkan cicilan terbuka yang jatuh tempo pada bulan kalender tersebut menurut zona waktu Asia/Jakarta. Jadwal juga mencakup tunggakan bulan sebelumnya.

## Versi dan footer

Footer ditampilkan oleh layout global pada halaman masuk, ganti password, dashboard, dan halaman kerja kedua peran. Nilainya berasal dari `config('app.version')`. Atur `APP_NAME=Lunasku` dan `APP_VERSION=1.3.0` di `.env` (isi dengan angka versi, tanpa awalan v). Setelah mengubah versi pada server dengan cache konfigurasi, jalankan `php artisan config:cache`.

## Upgrade ke 1.2.0

Backup database, lalu jalankan `npm ci && npm run build`, `php artisan migrate`, dan `php artisan optimize:clear`. Jangan gunakan `migrate:fresh` pada database existing. Perbarui nama dan versi di `.env` sesuai kebutuhan.

## Pengujian

```bash
php artisan test
```

Pengujian memakai SQLite di memori. Cakupan meliputi kepemilikan hutang, larangan akses Admin, login, password sementara, sesi lama setelah reset, perhitungan tenor, pembayaran berulang, filter pencarian, serta footer versi. File `tests/Feature/LunasakuTest.php` memuat skenarionya.

## Struktur utama

- `routes/web.php` memetakan rute dan peran. `routes/console.php` menyediakan pembuatan Admin.
- `app/Http/Controllers` menangani autentikasi, akun, dashboard, katalog, master hutang, jadwal, dan pembayaran.
- `app/Http/Middleware` memeriksa peran, versi sesi, serta masa berlaku password sementara.
- `app/Services/Ledger.php` membentuk jadwal di dalam transaksi database.
- `database/migrations` dan `database/seeders` mendefinisikan struktur dan referensi awal.
- `resources/views` berisi halaman Blade. `resources/views/layout.blade.php` memuat footer bersama.
- `public/assets/app.css` memuat tampilan desktop dan seluler.

## Konfigurasi server

Arahkan document root ke `public/`, gunakan HTTPS, lalu atur `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL`, dan `SESSION_SECURE_COOKIE=true`. Direktori `storage/` dan `bootstrap/cache/` memerlukan akses tulis. Simpan APP_KEY dan database secara persisten. Proyek menggunakan SQLite secara bawaan. Jika memilih MySQL, aktifkan PDO MySQL dan atur DB_CONNECTION, DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME, dan DB_PASSWORD sebelum migrasi. Pengujian paket ini menggunakan SQLite.

## Debt Lifecycle Management (v1.3.0)

- Edit informasi umum kapan saja selama hutang tidak diarsipkan. Jika belum ada pembayaran, nominal cicilan, tenor, dan jatuh tempo dapat diubah; jadwal hanya dibuat ulang jika berubah. Plafond lama yang tidak diketahui boleh tetap kosong.
- Setelah pembayaran dicatat, jadwal dikunci. Koreksi plafond memerlukan alasan dan tidak mengubah nominal pembayaran. Koreksi tanggal bayar dan pembatalan pencatatan memerlukan alasan; pembatalan mengembalikan cicilan ke belum lunas.
- Hutang tanpa pembayaran aktif dapat dipindah ke tempat sampah dan dipulihkan. Penghapusan permanen hanya dari tempat sampah dengan alasan dan konfirmasi HAPUS. Catatan audit tetap disimpan.
- Arsip hanya untuk hutang lunas. Hutang arsip tetap masuk statistik pembayaran dan riwayat, tetapi tidak muncul dalam master utama. Pulihkan dari arsip sebelum koreksi.
- Audit trail mencatat perubahan sejak v1.3.0, termasuk keadaan sebelum/sesudah dan alasan. Audit ini tidak mencatat tindakan historis sebelum pemasangan, dan bukan penyimpanan WORM/tamper-proof.
- Backup database sebelum upgrade; jalankan `npm run build`, `php artisan config:clear`, `php artisan view:clear`, `php artisan test`, lalu `php artisan migrate`. Sesuaikan APP_VERSION di .env secara manual. Rollback migration lifecycle memerlukan pemulihan backup database.
