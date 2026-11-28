# DATABASE DESIGN — SIPKBS

## 1. Tujuan

Dokumen ini menjelaskan rancangan basis data Sistem Informasi Pengelolaan Keuangan Bali Sunaran (SIPKBS).

Database digunakan untuk menyimpan dan mengelola:
- Data pelanggan.
- Data pekerjaan jasa kuras limbah.
- Pembayaran pelanggan.
- Biaya otomatis.
- Pengeluaran operasional.
- Transaksi pendanaan.
- Chart of Accounts (COA).
- Jurnal umum dan detail jurnal.
- Konfigurasi sistem.

Dokumen ini menjadi referensi bagi AI Agent dan developer ketika mengembangkan fitur yang berkaitan dengan database.

## 2. Teknologi Database

| Komponen | Teknologi |
|---|---|
| DBMS | MySQL |
| Database | sipkbs |
| Backend | Laravel 13 |
| ORM | Eloquent ORM |
| Schema Management | Laravel Migration |
| Data Initialization | Laravel Seeder |

Nama database dan teknologi harus diverifikasi kembali melalui konfigurasi environment dan repository aktual. Jangan membaca atau menampilkan isi rahasia `.env`.

## 3. Pendekatan Dokumentasi

Dokumentasi database dibagi menjadi dua bagian:

### 3.1 Struktur Aktual (As-Is)

Struktur aktual adalah tabel, kolom, constraint, index, dan relasi yang benar-benar didefinisikan oleh migration pada repository.

Nama tabel yang tercantum dalam laporan audit awal:

| No. | Nama Tabel | Status |
|---:|---|---|
| 1 | customers | Perlu verifikasi migration |
| 2 | jobs | Perlu verifikasi migration |
| 3 | payments | Perlu verifikasi migration |
| 4 | auto_billings | Perlu verifikasi migration |
| 5 | expenses | Perlu verifikasi migration |
| 6 | funding_transactions | Perlu verifikasi migration |
| 7 | accounts | Perlu verifikasi migration |
| 8 | transfers | Perlu verifikasi migration |
| 9 | reversals | Perlu verifikasi migration |
| 10 | journals | Perlu verifikasi migration |
| 11 | transactions | Perlu verifikasi migration |
| 12 | configurations | Perlu verifikasi migration |
| 13 | users | Perlu verifikasi migration |
| 14 | user_accounts | Perlu verifikasi migration |

**Catatan:** Daftar ini berasal dari nama file migration yang pernah dilaporkan oleh AI Agent. Belum semuanya dipastikan benar-benar membuat tabel. Periksa kode migration sebelum menggunakan daftar ini sebagai struktur final.

### 3.2 Struktur Target (To-Be)

Struktur target adalah rancangan database yang dibutuhkan untuk memenuhi aturan bisnis dan akuntansi SIPKBS.

Rancangan target harus:
- Mendukung seluruh aturan bisnis.
- Mendukung pencatatan akuntansi berpasangan.
- Memiliki relasi yang konsisten.
- Menghindari duplikasi transaksi.
- Mempertahankan riwayat transaksi keuangan.
- Tidak bertentangan dengan implementasi aktual tanpa proses evaluasi.

## 4. Kelompok Data dan Entitas

Entitas utama yang diperlukan dalam rancangan SIPKBS:

| Kelompok | Entitas | Fungsi |
|---|---|---|
| Operasional | Pelanggan | Menyimpan data pelanggan |
| Operasional | Pekerjaan | Menyimpan informasi pekerjaan jasa |
| Pembayaran | Pembayaran | Mencatat penerimaan pembayaran |
| Pembayaran | Biaya Otomatis | Mencatat biaya otomatis dari pekerjaan |
| Pengeluaran | Pengeluaran | Mencatat pengeluaran manual |
| Pendanaan | Transaksi Pendanaan | Mencatat modal dan pinjaman |
| Akuntansi | COA | Menyimpan daftar akun |
| Akuntansi | Jurnal Umum | Menyimpan informasi utama jurnal |
| Akuntansi | Detail Jurnal | Menyimpan rincian debit dan kredit |
| Konfigurasi | Pengaturan Biaya Otomatis | Menyimpan nilai dan persentase biaya otomatis |
| Pengguna | Users | Menyimpan akun Admin |

Nama entitas di atas merupakan konsep rancangan. Pemetaan ke nama tabel aktual harus diverifikasi.

## 5. Rancangan Relasi Entitas

Secara konseptual, hubungan antarentitas yang diperlukan adalah:

- Satu pelanggan dapat memiliki banyak pekerjaan.
- Satu pekerjaan memiliki satu pembayaran penuh setelah pekerjaan selesai.
- Satu pembayaran dapat menghasilkan tiga jenis biaya otomatis.
- Satu pekerjaan dapat memiliki pengeluaran yang berkaitan dengan pekerjaan jika memang diperlukan.
- Setiap transaksi keuangan dapat menghasilkan satu atau lebih jurnal.
- Satu jurnal memiliki beberapa detail jurnal.
- Setiap detail jurnal mengacu pada satu akun COA.
- Transaksi pendanaan menghasilkan pencatatan jurnal sesuai jenis transaksinya.

Ketentuan relasi:
- Relasi harus menggunakan foreign key yang valid.
- Hindari relasi yang mengarah ke tabel sendiri jika tidak memang dirancang sebagai relasi rekursif.
- Gunakan unique constraint untuk menjamin aturan satu pembayaran per pekerjaan apabila sesuai dengan aturan bisnis.
- Gunakan constraint atau validasi untuk mencegah biaya otomatis ganda.

**Status:** Relasi target ini bersifat konseptual. Implementasi foreign key dan constraint harus diperiksa pada migration aktual.

## 6. Rancangan Akuntansi dalam Database

Database harus mendukung pencatatan jurnal dengan prinsip:

Total Debit = Total Kredit

### 6.1 Jurnal Umum

Menyimpan informasi utama jurnal, seperti:
- Nomor jurnal.
- Tanggal jurnal.
- Keterangan.
- Referensi sumber transaksi.
- Status jurnal.
- Waktu pencatatan.

### 6.2 Detail Jurnal

Menyimpan rincian setiap akun dalam jurnal, seperti:
- Referensi jurnal.
- Referensi akun COA.
- Nilai debit.
- Nilai kredit.
- Keterangan detail.

Ketentuan:
- Setiap detail hanya boleh memiliki nilai debit atau kredit, bukan keduanya sekaligus.
- Nilai debit dan kredit harus positif jika digunakan.
- Total debit dan kredit harus seimbang.
- Jurnal harus memiliki sumber transaksi yang dapat ditelusuri.
- Validasi keseimbangan jurnal wajib dilakukan di backend.

Nama dan tipe kolom final mengikuti migration yang telah diverifikasi.

## 7. Chart of Accounts (COA)

SIPKBS menggunakan 12 akun tetap:

| Kode | Nama Akun | Kategori |
|---|---|---|
| 101 | Kas Tunai | Aset |
| 102 | Bank Operasional | Aset |
| 201 | Utang Bank | Liabilitas |
| 301 | Modal Pemilik Bali Sunaran | Ekuitas |
| 401 | Pendapatan Jasa Kuras Limbah | Pendapatan |
| 501 | Beban Upah Pekerja | Beban |
| 502 | Beban Uang Makan | Beban |
| 503 | Beban Pembuangan Limbah | Beban |
| 504 | Beban BBM (Solar) | Beban |
| 505 | Beban Bunga Pinjaman | Beban |
| 506 | Beban Perawatan Kendaraan | Beban |
| 507 | Beban Operasional Kantor & Komunikasi | Beban |

Ketentuan:
- COA diinisialisasi melalui Seeder.
- Kode akun menjadi identitas tetap.
- Akun 103 Armada tidak digunakan.
- Seluruh detail jurnal harus mengacu pada akun COA yang valid.

## 8. Aturan Integritas Database

Database harus menjaga konsistensi data dengan ketentuan:

1. Foreign key harus mengarah ke primary key yang benar.
2. Data transaksi tidak boleh kehilangan relasi ke sumbernya.
3. Nilai nominal transaksi tidak boleh negatif.
4. Pembayaran tidak boleh melebihi nilai pekerjaan jika pembayaran penuh menjadi aturan sistem.
5. Biaya otomatis tidak boleh dibuat dua kali untuk jenis yang sama pada pembayaran yang sama.
6. Setiap jurnal harus seimbang.
7. Satu pekerjaan hanya boleh memiliki satu pembayaran penuh.
8. Akun sumber dana harus mengacu pada Kas Tunai atau Bank Operasional.
9. Transaksi historis harus dapat ditelusuri.
10. Penghapusan data keuangan harus mengikuti mekanisme pembatalan atau reversal.

Implementasi constraint dapat menggunakan kombinasi:
- Database constraint.
- Foreign key.
- Unique index.
- Laravel validation.
- Database transaction.
- Application-level business rules.

## 9. Database Migration dan Seeder

Ketentuan pengelolaan database:
- Semua perubahan struktur database harus menggunakan Laravel Migration.
- Data awal COA dan konfigurasi biaya otomatis disediakan melalui Seeder.
- Jangan mengubah struktur database secara manual tanpa migration.
- Jangan menjalankan `migrate:fresh` atau `db:wipe` pada database yang berisi data penting tanpa persetujuan.
- Perubahan migration yang sudah digunakan bersama tim harus dipertimbangkan dampaknya terhadap anggota lain.
- Jangan menghapus migration lama secara sembarangan.

## 10. Instruksi untuk AI Agent

Sebelum mengembangkan fitur database:

1. Baca dokumen ini.
2. Baca `BUSINESS_RULES.md`.
3. Baca `ACCOUNTING_RULES.md`.
4. Periksa migration aktual sebelum membuat migration baru.
5. Periksa Model dan relasi Eloquent yang sudah ada.
6. Jangan mengasumsikan nama tabel atau kolom.
7. Jangan membuat tabel duplikat.
8. Jangan mengubah struktur database tanpa memahami dampaknya.
9. Jangan menjalankan perintah yang berpotensi menghapus data tanpa persetujuan Project Manager.
10. Jika dokumentasi berbeda dengan migration aktual, laporkan perbedaannya terlebih dahulu.

## 11. Informasi yang Perlu Dilengkapi

Bagian berikut harus diperbarui setelah pemeriksaan repository:

- [ ] Daftar tabel aktual yang benar-benar dibuat.
- [ ] Spesifikasi kolom seluruh tabel.
- [ ] Primary key setiap tabel.
- [ ] Foreign key dan relasi aktual.
- [ ] Unique constraint dan index.
- [ ] ERD berdasarkan struktur aktual.
- [ ] Pemetaan struktur aktual terhadap rancangan target.
- [ ] Daftar ketidaksesuaian yang perlu diperbaiki.

Dokumen ini harus diperbarui setiap kali terdapat perubahan signifikan pada struktur database SIPKBS.