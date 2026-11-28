# PROJECT CONTEXT — SIPKBS

## 1. Informasi Proyek

- **Nama Sistem:** Sistem Informasi Pengelolaan Keuangan Bali Sunaran (SIPKBS)
- **Nama Usaha:** Bali Sunaran
- **Bidang Usaha:** Jasa Kuras Limbah
- **Tahun Berdiri:** 2015
- **Lokasi:** Bali, Indonesia
- **Jenis Aplikasi:** Web-Based Information System

## 2. Deskripsi Proyek

SIPKBS merupakan sistem informasi berbasis web yang dikembangkan untuk membantu Bali Sunaran dalam mengelola aktivitas operasional dan keuangan usaha secara terintegrasi.

Sebelumnya, pencatatan keuangan masih dilakukan secara manual menggunakan buku. Hal tersebut menyebabkan pemilik kesulitan memantau pemasukan, pengeluaran, saldo kas, saldo bank, dan kondisi keuangan usaha.

Sistem ini dikembangkan untuk mengintegrasikan pencatatan pekerjaan, pembayaran, pengeluaran, pendanaan, serta proses akuntansi.

## 3. Tujuan Pengembangan

1. Digitalisasi pencatatan keuangan.
2. Pengelolaan data pelanggan dan pekerjaan.
3. Pencatatan pembayaran jasa.
4. Otomatisasi biaya operasional tertentu.
5. Pengelolaan pemasukan dan pengeluaran.
6. Pengelolaan modal dan pinjaman.
7. Integrasi transaksi dengan jurnal akuntansi.
8. Penyediaan laporan keuangan.
9. Penyajian informasi keuangan melalui dashboard.

## 4. Teknologi

| Komponen | Teknologi |
|---|---|
| Backend | Laravel 13 |
| Programming Language | PHP 8.5.6 |
| Database | MySQL/MariaDB |
| Frontend | Laravel Blade |
| CSS Framework | Bootstrap |
| Version Control | Git |
| Repository | GitHub |

## 5. Pengguna Sistem

Sistem hanya memiliki satu role, yaitu Admin.

Admin bertanggung jawab atas seluruh aktivitas pengelolaan sistem.

Tidak terdapat login pelanggan maupun multi-role.

## 6. Ruang Lingkup Sistem

### Modul Utama

1. Autentikasi Admin.
2. Dashboard.
3. Manajemen Pelanggan.
4. Manajemen Pekerjaan.
5. Manajemen Pembayaran.
6. Pengeluaran.
7. Transaksi Pendanaan.
8. Chart of Accounts (COA).
9. Jurnal Umum.
10. Laporan Keuangan.
11. Pengaturan Biaya Otomatis.

## 7. Prinsip Pengembangan

- Menggunakan arsitektur Laravel.
- Mengutamakan kode yang modular dan mudah dipelihara.
- Menggunakan Eloquent ORM.
- Menggunakan database migration dan seeder.
- Memisahkan tanggung jawab setiap komponen