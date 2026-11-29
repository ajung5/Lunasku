# Lunasaku v1.1.0

Jalankan paket Python dari root proyek yang memuat artisan, .env, dan vendor.
Paket membuat backup source serta database dalam storage/app/private sebelum migrasi.
Jika terjadi kegagalan, ikuti lokasi backup dan pesan pada terminal. Paket dipertahankan saat gagal.

- Nominal rupiah memakai awalan Rp dan titik ribuan otomatis.
- Tampilan menggunakan Tailwind CSS 4.1.18. Hasil build sudah disertakan.
- Untuk mengubah desain, edit resources/css/app.css, lalu jalankan npm ci dan npm run build. Gunakan Node.js 20 atau lebih baru.
- Kartu pencarian dashboard menggunakan grid responsif.
- Pengeluaran adalah pembayaran hutang berdasarkan tanggal bayar aktual. Pilih harian, bulanan, tahunan, atau rentang custom lalu klik Terapkan. Tanggal acuan menentukan hari, bulan, atau tahun. Rentang custom menggunakan kolom Dari dan Sampai.
- Master pemberi pinjaman, kategori, dan jenis menerima data pribadi User. Referensi umum dari Admin tersedia bersama referensi pribadi. Setiap User hanya dapat memakai referensi pribadi miliknya.
- Migrasi menyalin pemberi pinjaman dari setiap hutang lama ke master milik pemilik hutang dan mengisi relasinya. Nama pemberi pinjaman di catatan lama tetap tersimpan sebagai snapshot.
- Pilihan baris 10, 25, 50, dan 100 tersedia pada tabel pengguna, master hutang, jadwal, pembayaran, detail cicilan, riwayat per hutang, serta referensi.
- Footer menampilkan v1.1.0. Installer memperbarui APP_VERSION di .env.

Spreadsheet referensi digunakan untuk hubungan master, jadwal, dan pembayaran serta istilah platform/pemberi pinjaman. Data transaksi spreadsheet tidak diimpor oleh paket ini. Perhitungan pembayaran tetap satu pembayaran penuh per cicilan.

Migrasi referensi pribadi bersifat maju. Pemulihan ke versi lama menggunakan backup database dan source yang dibuat pada pemasangan. Database SQLite dan MySQL didukung oleh langkah backup installer. Pengujian otomatis paket dilakukan dengan SQLite.
