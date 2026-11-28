# ACCOUNTING RULES — SIPKBS

## 1. Tujuan

Dokumen ini berisi aturan dan ketentuan akuntansi yang harus diterapkan dalam Sistem Informasi Pengelolaan Keuangan Bali Sunaran (SIPKBS).

Seluruh fitur keuangan harus mengikuti aturan dalam dokumen ini agar pencatatan transaksi konsisten, dapat ditelusuri, dan sesuai dengan prinsip akuntansi berpasangan (*double-entry bookkeeping*).

AI Agent wajib membaca dokumen ini sebelum mengembangkan atau mengubah fitur yang berkaitan dengan transaksi keuangan.

## 2. Prinsip Dasar Akuntansi

SIPKBS menggunakan metode pencatatan berpasangan (*double-entry bookkeeping*).

Ketentuan:
- Setiap jurnal harus memiliki sisi debit dan kredit.
- Total debit harus sama dengan total kredit.
- Setiap transaksi keuangan harus dapat ditelusuri ke sumber transaksinya.
- Transaksi yang sudah tercatat tidak boleh dihapus sembarangan.
- Perubahan atau pembatalan transaksi harus mempertahankan riwayat pencatatan.
- Saldo akun harus mencerminkan transaksi yang telah dicatat secara sah.

Persamaan dasar akuntansi:

Aset = Liabilitas + Ekuitas

## 3. Chart of Accounts (COA)

SIPKBS menggunakan 12 akun COA tetap sebagai berikut:

| Kode | Nama Akun | Kategori | Posisi Normal |
|---|---|---|---|
| 101 | Kas Tunai | Aset | Debit |
| 102 | Bank Operasional | Aset | Debit |
| 201 | Utang Bank | Liabilitas | Kredit |
| 301 | Modal Pemilik Bali Sunaran | Ekuitas | Kredit |
| 401 | Pendapatan Jasa Kuras Limbah | Pendapatan | Kredit |
| 501 | Beban Upah Pekerja | Beban | Debit |
| 502 | Beban Uang Makan | Beban | Debit |
| 503 | Beban Pembuangan Limbah | Beban | Debit |
| 504 | Beban BBM (Solar) | Beban | Debit |
| 505 | Beban Bunga Pinjaman | Beban | Debit |
| 506 | Beban Perawatan Kendaraan | Beban | Debit |
| 507 | Beban Operasional Kantor & Komunikasi | Beban | Debit |

Ketentuan COA:
- Sistem menggunakan tepat 12 akun tersebut sebagai COA awal.
- Kode dan nama akun merupakan data tetap yang menjadi acuan sistem.
- Jangan membuat akun baru atau mengubah kode akun tanpa persetujuan.
- Tidak menggunakan akun Armada (103).
- Kas Tunai (101) dan Bank Operasional (102) merupakan akun sumber dana yang digunakan dalam transaksi.

## 4. Aturan Pendapatan

Pendapatan utama Bali Sunaran berasal dari jasa kuras limbah.

Ketentuan:
- Pendapatan jasa dicatat ketika pembayaran dari pelanggan benar-benar diterima.
- Pekerjaan berstatus Dipesan belum menghasilkan pendapatan.
- Pekerjaan berstatus Selesai berarti pekerjaan telah diselesaikan dan dibayar penuh.
- Tidak ada pencatatan uang muka, cicilan, atau piutang pelanggan.

Jurnal penerimaan pembayaran jasa:

| Akun | Debit | Kredit |
|---|---:|---:|
| Kas Tunai / Bank Operasional | Nilai pembayaran | - |
| Pendapatan Jasa Kuras Limbah | - | Nilai pembayaran |

Sumber akun debit ditentukan oleh Admin berdasarkan sumber dana yang dipilih.

## 5. Aturan Biaya Otomatis

Ketika pekerjaan diselesaikan dan pembayaran dicatat, sistem membuat tiga pengeluaran otomatis.

| Jenis Biaya | Ketentuan |
|---|---|
| Upah Pekerja | 30% dari nilai jasa |
| Pembuangan Limbah | Rp150.000 |
| Uang Makan | Rp50.000 |

Ketentuan:
- Biaya otomatis dibuat berdasarkan pembayaran pekerjaan yang berhasil dicatat.
- Setiap pembayaran hanya boleh menghasilkan satu biaya untuk setiap jenis biaya otomatis.
- Sistem harus mencegah duplikasi biaya otomatis.
- Nilai biaya mengikuti konfigurasi yang berlaku saat transaksi diselesaikan.
- Perubahan konfigurasi tidak boleh mengubah biaya pada transaksi historis.
- Admin menentukan sumber dana Kas Tunai atau Bank Operasional untuk setiap biaya otomatis.
- Setiap biaya otomatis langsung dicatat sebagai pengeluaran yang sudah dibayar.

Contoh jurnal biaya otomatis:

| Akun | Debit | Kredit |
|---|---:|---:|
| Beban Upah Pekerja | Nilai upah | - |
| Kas Tunai / Bank Operasional | - | Nilai upah |

Pola yang sama berlaku untuk Beban Pembuangan Limbah dan Beban Uang Makan.

## 6. Aturan Pengeluaran Manual

Pengeluaran selain biaya otomatis dicatat secara manual oleh Admin.

Contoh:
- Pembelian BBM (Solar).
- Perawatan kendaraan.
- Operasional kantor dan komunikasi.
- Pengeluaran lain yang relevan dengan kegiatan usaha.

Ketentuan:
- Nilai pengeluaran menggunakan jumlah aktual.
- Pengeluaran dicatat ketika pembayaran benar-benar dilakukan.
- Admin memilih akun sumber dana, yaitu Kas Tunai atau Bank Operasional.
- Admin dapat mengunggah bukti pengeluaran.
- BBM tidak dibuat sebagai biaya otomatis.
- Sistem tidak boleh menganggap seluruh pengeluaran sebagai biaya pekerjaan otomatis.

Contoh jurnal pembelian BBM:

| Akun | Debit | Kredit |
|---|---:|---:|
| Beban BBM (Solar) | Nilai BBM | - |
| Kas Tunai / Bank Operasional | - | Nilai BBM |

## 7. Aturan Tambahan Modal Pemilik

Tambahan modal merupakan setoran dana dari pemilik untuk usaha.

Jurnal:

| Akun | Debit | Kredit |
|---|---:|---:|
| Kas Tunai / Bank Operasional | Nilai modal | - |
| Modal Pemilik Bali Sunaran | - | Nilai modal |

Ketentuan:
- Tambahan modal bukan pendapatan usaha.
- Admin menentukan akun penerimaan dana.
- Transaksi harus dicatat sebagai penambahan ekuitas.

## 8. Aturan Penerimaan Pinjaman Bank

Penerimaan pinjaman merupakan dana yang diterima usaha dari pihak bank.

Jurnal:

| Akun | Debit | Kredit |
|---|---:|---:|
| Kas Tunai / Bank Operasional | Nilai pinjaman | - |
| Utang Bank | - | Nilai pinjaman |

Ketentuan:
- Penerimaan pinjaman bukan pendapatan usaha.
- Nilai pinjaman menambah liabilitas.
- Admin menentukan akun penerimaan dana.

## 9. Aturan Pembayaran Pokok Pinjaman

Pembayaran pokok pinjaman merupakan pengurangan kewajiban kepada bank.

Jurnal:

| Akun | Debit | Kredit |
|---|---:|---:|
| Utang Bank | Nilai pokok | - |
| Kas Tunai / Bank Operasional | - | Nilai pokok |

Ketentuan:
- Pembayaran pokok pinjaman bukan beban operasional.
- Pembayaran mengurangi saldo Utang Bank.
- Admin memilih sumber dana pembayaran.

## 10. Aturan Beban Bunga Pinjaman

Bunga pinjaman merupakan biaya yang timbul akibat penggunaan dana pinjaman.

Jurnal:

| Akun | Debit | Kredit |
|---|---:|---:|
| Beban Bunga Pinjaman | Nilai bunga | - |
| Kas Tunai / Bank Operasional | - | Nilai bunga |

Ketentuan:
- Bunga pinjaman dicatat sebagai beban.
- Pembayaran bunga harus dibedakan dari pembayaran pokok pinjaman.
- Nilai bunga tidak boleh digabungkan dengan pembayaran pokok dalam satu klasifikasi transaksi.

## 11. Aturan Transfer Antar Akun

Transfer merupakan perpindahan dana antara Kas Tunai dan Bank Operasional.

Jurnal transfer:

| Akun | Debit | Kredit |
|---|---:|---:|
| Akun Tujuan | Nilai transfer | - |
| Akun Asal | - | Nilai transfer |

Ketentuan:
- Transfer bukan pendapatan.
- Transfer bukan pengeluaran operasional.
- Transfer tidak mengubah total aset, hanya memindahkan saldo antar akun.
- Akun asal dan tujuan tidak boleh sama.
- Nilai transfer harus lebih besar dari nol.

## 12. Aturan Pembatalan dan Koreksi Transaksi

Transaksi yang sudah memiliki jurnal tidak boleh langsung dihapus secara permanen.

Ketentuan:
- Koreksi harus mempertahankan riwayat transaksi.
- Pembatalan transaksi harus memiliki alasan.
- Jika transaksi sudah diposting ke jurnal, gunakan mekanisme pembalikan jurnal (*reversal*) atau prosedur koreksi yang terkontrol.
- Jurnal pembalikan harus dapat ditelusuri ke jurnal asal.
- Jangan mengubah transaksi historis tanpa memperhitungkan dampaknya terhadap jurnal dan saldo akun.

## 13. Validasi Jurnal

Setiap proses pencatatan jurnal wajib memenuhi ketentuan berikut:

1. Jurnal memiliki tanggal transaksi.
2. Jurnal memiliki sumber transaksi yang jelas.
3. Jurnal memiliki minimal satu detail debit dan satu detail kredit.
4. Total debit harus sama dengan total kredit.
5. Nilai setiap detail jurnal harus lebih besar dari nol.
6. Akun yang digunakan harus terdaftar dalam COA.
7. Jurnal tidak boleh memiliki detail yang tidak valid.
8. Sumber transaksi tidak boleh menghasilkan jurnal duplikat.

Validasi harus dilakukan pada sisi backend, bukan hanya melalui tampilan frontend.

## 14. Saldo Akun dan Laporan Keuangan

Saldo akun harus dihitung berdasarkan jurnal yang sah dan telah diposting.

Sistem perlu mendukung laporan:
- Jurnal Umum.
- Buku Besar.
- Neraca Saldo.
- Laporan Laba Rugi.
- Neraca.

Ketentuan:
- Pendapatan dan beban digunakan untuk menghitung laba atau rugi.
- Modal dan pinjaman tidak boleh diklasifikasikan sebagai pendapatan jasa.
- Pembayaran pokok pinjaman tidak boleh diklasifikasikan sebagai beban.
- Transfer antar akun tidak boleh memengaruhi laba atau rugi.
- Laporan harus menggunakan data jurnal yang valid.

## 15. Instruksi untuk AI Agent

Sebelum mengembangkan atau mengubah fitur keuangan:

1. Baca dokumen ini.
2. Baca `BUSINESS_RULES.md`.
3. Periksa implementasi database aktual pada migration dan model terkait.
4. Pastikan perubahan mengikuti prinsip debit dan kredit.
5. Jangan mengubah COA tanpa persetujuan.
6. Jangan membuat transaksi keuangan tanpa sumber transaksi yang jelas.
7. Jangan membuat jurnal yang tidak seimbang.
8. Jangan menghapus transaksi historis secara langsung.
9. Jangan mengubah aturan bisnis yang sudah ditetapkan tanpa persetujuan Project Manager.

Jika terdapat perbedaan antara dokumentasi dan implementasi aktual, jangan langsung mengubah kode. Laporkan perbedaannya terlebih dahulu kepada Project Manager.