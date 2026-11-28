# SYSTEM ARCHITECTURE — SIPKBS

## 1. Tujuan

Dokumen ini menjelaskan arsitektur dan teknologi yang digunakan dalam pengembangan Sistem Informasi Pengelolaan Keuangan Bali Sunaran (SIPKBS).

Dokumen ini menjadi pedoman bagi developer dan AI Agent agar pengembangan sistem memiliki struktur yang konsisten, terorganisasi, dan mudah dipelihara.

## 2. Arsitektur Sistem

SIPKBS dikembangkan sebagai aplikasi web menggunakan pendekatan arsitektur berbasis Laravel.

Secara umum, sistem terdiri dari tiga komponen utama:

1. Presentation Layer (Frontend)
2. Application Layer (Backend)
3. Data Layer (Database)

Alur komunikasi:

Browser Admin → Laravel Routes → Middleware → Controller → Model/Eloquent → MySQL Database

Hasil pemrosesan dikirim kembali melalui Controller untuk ditampilkan pada halaman web menggunakan Blade.

## 3. Teknologi yang Digunakan

| Komponen | Teknologi | Keterangan |
|---|---|---|
| Backend | Laravel 13 | Framework utama aplikasi |
| Bahasa Backend | PHP 8.5.6 | Bahasa pemrograman server |
| Frontend | Laravel Blade | Template tampilan |
| CSS Framework | Bootstrap | Styling dan komponen UI |
| Database | MySQL | Penyimpanan data |
| ORM | Eloquent ORM | Interaksi aplikasi dengan database |
| Database Management | Laravel Migration & Seeder | Pengelolaan struktur dan data awal |
| Version Control | Git | Pengelolaan versi kode |
| Repository | GitHub | Kolaborasi dan penyimpanan kode |
| Local Development | Local PHP Environment | Menjalankan aplikasi pada komputer developer |

Catatan: Teknologi di atas berdasarkan konfigurasi dan keputusan pengembangan yang telah ditetapkan. Periksa repository aktual sebelum mengganti atau menambahkan teknologi.

## 4. Arsitektur Frontend

Frontend bertugas menyediakan antarmuka bagi Admin untuk berinteraksi dengan sistem.

Teknologi:
- Laravel Blade.
- HTML.
- CSS.
- Bootstrap.
- JavaScript jika diperlukan.

Tanggung jawab frontend:
- Menampilkan dashboard.
- Menampilkan data pelanggan.
- Menampilkan data pekerjaan.
- Menampilkan pembayaran.
- Menampilkan pengeluaran.
- Menampilkan transaksi pendanaan.
- Menampilkan jurnal dan laporan keuangan.
- Menyediakan form input dan validasi dasar.
- Menampilkan notifikasi hasil proses.

Frontend tidak boleh menjadi satu-satunya tempat validasi aturan bisnis dan keuangan. Validasi utama tetap dilakukan di backend.

## 5. Arsitektur Backend

Backend menggunakan Laravel 13 sebagai pusat pemrosesan sistem.

Komponen utama:

### 5.1 Routes

File route digunakan untuk menentukan endpoint atau alamat halaman aplikasi.

File utama:
- `routes/web.php`

Tanggung jawab:
- Mendefinisikan URL.
- Menghubungkan request dengan Controller.
- Menerapkan middleware pada route yang membutuhkan autentikasi.

### 5.2 Middleware

Middleware digunakan untuk memeriksa request sebelum diteruskan ke Controller.

Tanggung jawab:
- Memastikan pengguna sudah login.
- Membatasi akses halaman hanya kepada Admin.
- Melindungi halaman dan proses yang membutuhkan autentikasi.

SIPKBS hanya menggunakan satu role aplikasi, yaitu Admin.

### 5.3 Controllers

Controller menangani request dari pengguna dan mengatur proses aplikasi.

Controller yang dapat dikembangkan sesuai kebutuhan:
- AuthController
- DashboardController
- PelangganController
- PekerjaanController
- PembayaranController
- PengeluaranController
- PendanaanController
- CoaController
- JurnalController
- LaporanController
- PengaturanController

Nama dan keberadaan Controller harus mengikuti struktur repository aktual. Jangan membuat Controller duplikat jika fungsinya sudah tersedia.

### 5.4 Models

Model merepresentasikan data dan menyediakan interaksi dengan database melalui Eloquent ORM.

Tanggung jawab:
- Mendefinisikan relasi antarentitas.
- Mengelola akses data.
- Menentukan atribut yang dapat diisi.
- Menyediakan query database.
- Mendukung proses penyimpanan dan pengambilan data.

### 5.5 Services

Untuk proses bisnis yang kompleks, logika dapat dipisahkan ke dalam Service Class.

Contoh tanggung jawab:
- Memproses penyelesaian pekerjaan.
- Mencatat pembayaran.
- Menghasilkan biaya otomatis.
- Membuat jurnal otomatis.
- Memproses pembatalan transaksi.
- Menghasilkan laporan keuangan.

Service Class digunakan jika memang diperlukan. Hindari membuat abstraksi berlebihan untuk proses sederhana.

## 6. Arsitektur Database

Database menggunakan MySQL dan diakses melalui Eloquent ORM.

Pengelolaan struktur:
- Migration untuk membuat dan mengubah tabel.
- Seeder untuk memasukkan data awal.
- Model untuk merepresentasikan tabel.
- Foreign key untuk menjaga integritas relasi.

Kelompok data utama:
- Operasional.
- Pembayaran.
- Pengeluaran.
- Pendanaan.
- Akuntansi.
- Pengguna.
- Konfigurasi.

Detail tabel dan relasi dijelaskan dalam `DATABASE_DESIGN.md`.

## 7. Alur Proses Sistem

### 7.1 Alur Pekerjaan dan Pembayaran

1. Admin memasukkan data pelanggan.
2. Admin membuat data pekerjaan.
3. Status pekerjaan menjadi Dipesan.
4. Setelah pekerjaan selesai, pembayaran diterima dari pelanggan.
5. Admin mencatat pembayaran.
6. Admin memilih metode pembayaran dan sumber dana.
7. Sistem mengubah status pekerjaan menjadi Selesai.
8. Sistem membuat tiga biaya otomatis.
9. Sistem membuat jurnal pembayaran dan jurnal biaya otomatis.
10. Data tersedia untuk laporan keuangan.

Proses pencatatan pembayaran, biaya otomatis, perubahan status, dan jurnal harus dilakukan secara konsisten menggunakan database transaction.

### 7.2 Alur Pengeluaran Manual

1. Admin membuka menu pengeluaran.
2. Admin mengisi kategori dan nominal pengeluaran.
3. Admin memilih sumber dana.
4. Admin mengunggah bukti jika tersedia atau diwajibkan.
5. Sistem menyimpan pengeluaran.
6. Sistem membuat jurnal pengeluaran.
7. Saldo akun diperbarui berdasarkan jurnal yang sah.

### 7.3 Alur Transaksi Pendanaan

1. Admin memilih jenis transaksi pendanaan.
2. Admin memasukkan nominal dan tanggal.
3. Admin memilih akun sumber atau penerimaan dana.
4. Sistem menentukan akun COA terkait.
5. Sistem menyimpan transaksi.
6. Sistem membuat jurnal sesuai jenis transaksi.

Jenis transaksi:
- Tambahan Modal Pemilik.
- Penerimaan Pinjaman Bank.
- Pembayaran Pokok Pinjaman.
- Pembayaran Bunga Pinjaman.

### 7.4 Alur Pelaporan

1. Admin memilih jenis laporan.
2. Admin menentukan periode laporan.
3. Backend mengambil data jurnal yang valid.
4. Sistem mengolah saldo debit dan kredit.
5. Sistem menampilkan laporan.

Laporan harus berasal dari pencatatan akuntansi yang valid, bukan sekadar menjumlahkan seluruh transaksi tanpa klasifikasi.

## 8. Autentikasi dan Hak Akses

SIPKBS menggunakan satu role, yaitu Admin.

Ketentuan:
- Admin harus login untuk mengakses fitur internal.
- Tidak ada login pelanggan.
- Tidak ada role terpisah untuk kasir, manajer, atau staf.
- Hak akses dikelola melalui autentikasi dan middleware.
- Jangan menambahkan sistem multi-role tanpa persetujuan Project Manager.

## 9. Pengelolaan File

Sistem dapat menyimpan file bukti pembayaran dan bukti pengeluaran.

Ketentuan:
- Validasi jenis dan ukuran file di backend.
- File disimpan menggunakan mekanisme Laravel Storage.
- File tidak boleh disimpan dengan nama asli pengguna tanpa pengamanan yang sesuai.
- Akses file harus mempertimbangkan autentikasi.
- Jangan menyimpan file sensitif di direktori publik tanpa alasan dan pengamanan.
- Bukti transaksi harus dapat dikaitkan dengan transaksi yang benar.

## 10. Version Control dan Kolaborasi

Pengembangan menggunakan Git dan GitHub.

Pembagian tanggung jawab tim:

| Anggota | Tanggung Jawab |
|---|---|
| Yuda | Project Manager |
| Jesen | UI/UX dan Frontend |
| Komang | Backend dan Database |

Ketentuan kolaborasi:
- Setiap anggota bekerja melalui branch masing-masing atau branch fitur sesuai kesepakatan tim.
- Jangan langsung mengubah branch utama tanpa prosedur review yang disepakati.
- Commit harus memiliki pesan yang jelas.
- Perubahan migration perlu dikomunikasikan kepada anggota tim.
- Jangan mengunggah file `.env`, password, token, atau kredensial rahasia ke GitHub.

## 11. Lingkungan Pengembangan

Pengembangan dilakukan pada komputer lokal masing-masing anggota.

Ketentuan:
- Setiap developer menggunakan konfigurasi environment lokal.
- Setiap developer harus memiliki database development yang sesuai.
- File `.env` tidak dibagikan melalui repository.
- `.env.example` digunakan sebagai referensi konfigurasi tanpa kredensial rahasia.
- Perubahan dependency harus dicatat melalui Composer atau package manager terkait.

## 12. Instruksi untuk AI Agent

Sebelum melakukan perubahan arsitektur:

1. Baca dokumen ini.
2. Baca `PROJECT_CONTEXT.md`.
3. Periksa struktur repository aktual.
4. Periksa implementasi yang sudah ada.
5. Jangan mengganti framework atau teknologi tanpa persetujuan.
6. Jangan membuat struktur folder berlebihan.
7. Gunakan pola Laravel yang sesuai.
8. Jaga pemisahan tanggung jawab antara frontend, backend, dan database.
9. Pastikan perubahan tidak merusak fitur yang sudah berjalan.
10. Laporkan perubahan arsitektur yang berdampak besar sebelum menerapkannya.

Jika terdapat perbedaan antara dokumentasi dan kode aktual, identifikasi perbedaannya dan laporkan kepada Project Manager.

## 13. Informasi yang Perlu Diperbarui

- [ ] Struktur folder aplikasi aktual.
- [ ] Daftar Controller aktual.
- [ ] Daftar Model aktual.
- [ ] Daftar Service Class jika digunakan.
- [ ] Detail autentikasi yang diterapkan.
- [ ] Mekanisme penyimpanan file aktual.
- [ ] Alur deployment dan hosting.
- [ ] Diagram arsitektur sistem final.