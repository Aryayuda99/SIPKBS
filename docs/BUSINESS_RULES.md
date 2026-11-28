# BUSINESS RULES — SIPKBS

## 1. Tujuan

Dokumen ini menjelaskan seluruh aturan bisnis yang harus dipatuhi dalam pengembangan Sistem Informasi Pengelolaan Keuangan Bali Sunaran (SIPKBS).

Seluruh implementasi fitur harus mengikuti aturan dalam dokumen ini.

## 2. Pengguna Sistem

Sistem hanya memiliki satu role:

**Admin**

Admin memiliki hak akses untuk:
- Mengelola pelanggan.
- Mengelola pekerjaan.
- Mencatat pembayaran.
- Mengunggah bukti pembayaran.
- Mengelola pengeluaran.
- Mengelola transaksi pendanaan.
- Mengelola pengaturan biaya otomatis.
- Melihat jurnal dan laporan keuangan.

Tidak ada login pelanggan atau multi-role.

## 3. Aturan Pelanggan

- Data pelanggan dikelola oleh Admin.
- Pelanggan tidak memiliki akun.
- Satu pelanggan dapat memiliki beberapa pekerjaan.
- Data pelanggan harus dapat digunakan kembali pada transaksi berikutnya.

## 4. Aturan Pekerjaan

Jenis layanan hanya satu:

**Jasa Kuras Limbah**

Status pekerjaan hanya:

| Status | Keterangan |
|---|---|
| Dipesan | Pekerjaan sudah dicatat, belum selesai dan belum dibayar |
| Selesai | Pekerjaan telah selesai dan pembayaran telah diterima penuh |

Aturan:
- Tidak ada pembayaran uang muka.
- Tidak ada cicilan.
- Tidak ada pembayaran sebagian.
- Tidak ada piutang pelanggan.
- Pekerjaan hanya boleh berstatus Selesai setelah pembayaran diterima.
- Satu pekerjaan memiliki pembayaran penuh sesuai nilai jasa yang disepakati.

## 5. Aturan Pembayaran

Pembayaran dilakukan setelah pekerjaan selesai.

Metode pembayaran:

1. Tunai.
2. Transfer.

Sumber dana:

1. Kas Tunai (101).
2. Bank Operasional (102).

Metode pembayaran dan sumber dana adalah dua informasi berbeda.

Contoh:
- Metode pembayaran: Transfer.
- Sumber dana: Bank Operasional.

Ketentuan:
- Admin hanya mencatat pembayaran setelah uang benar-benar diterima.
- Pembayaran harus sesuai dengan nilai pekerjaan.
- Admin mengunggah bukti pembayaran berupa gambar atau dokumen.
- Sistem tidak menghasilkan kwitansi otomatis.
- Tidak ada pembayaran bertahap.
- Setiap pekerjaan hanya memiliki satu pembayaran penuh.

## 6. Aturan Biaya Otomatis

Ketika pembayaran pekerjaan berhasil dicatat, sistem membuat tiga biaya otomatis.

| Jenis Biaya | Nilai |
|---|---:|
| Upah Pekerja | 30% dari nilai jasa |
| Pembuangan Limbah | Rp150.000 |
| Uang Makan | Rp50.000 |

Contoh:

Nilai pekerjaan = Rp1.000.000.

Perhitungan:
- Upah Pekerja = Rp300.000.
- Pembuangan Limbah = Rp150.000.
- Uang Makan = Rp50.000.

Total biaya otomatis = Rp500.000.

Ketentuan:
- Biaya otomatis langsung berstatus sudah dibayar.
- Admin memilih sumber dana setiap biaya otomatis.
- Sumber dana berupa Kas Tunai (101) atau Bank Operasional (102).
- Biaya otomatis dibuat satu kali untuk setiap pembayaran dan jenis biaya.
- Sistem wajib mencegah duplikasi.
- Nominal biaya harus mengambil konfigurasi dari pengaturan biaya otomatis, bukan ditulis berulang kali secara hardcoded.

## 7. Aturan Pengeluaran Manual

Pengeluaran manual digunakan untuk biaya yang tidak termasuk biaya otomatis.

Contoh:
- BBM/Solar.
- Perawatan kendaraan.
- Operasional kantor.
- Komunikasi.
- Pengeluaran lainnya.

Ketentuan:
- Pengeluaran dicatat ketika transaksi benar-benar terjadi.
- Admin mengisi nominal pengeluaran.
- Admin memilih sumber dana.
- Admin dapat mengunggah bukti transaksi.
- BBM tidak memiliki nominal otomatis atau tarif tetap.
- Pengeluaran manual tidak boleh otomatis dibuat hanya karena pekerjaan selesai.

## 8. Aturan Transaksi Pendanaan

Sistem mendukung tiga jenis transaksi pendanaan:

### 8.1 Tambahan Modal Pemilik

Merupakan tambahan dana dari pemilik usaha.

Pencatatan:
- Debit: Kas Tunai atau Bank Operasional.
- Kredit: Modal Pemilik Bali Sunaran.

Bukan pendapatan jasa.

### 8.2 Penerimaan Pinjaman Bank

Merupakan dana pinjaman yang diterima dari bank.

Pencatatan:
- Debit: Kas Tunai atau Bank Operasional.
- Kredit: Utang Bank.

Bukan pendapatan.

### 8.3 Pembayaran Pokok Pinjaman

Merupakan pembayaran untuk mengurangi kewajiban pinjaman.

Pencatatan:
- Debit: Utang Bank.
- Kredit: Kas Tunai atau Bank Operasional.

Bukan beban operasional.

Beban bunga pinjaman dicatat terpisah sebagai pengeluaran.

## 9. Aturan Akuntansi

Sistem menggunakan metode double-entry bookkeeping.

Ketentuan:
- Setiap jurnal minimal memiliki satu debit dan satu kredit.
- Total debit harus sama dengan total kredit.
- Setiap detail jurnal harus terhubung dengan COA.
- Sumber dana harus sesuai dengan akun Kas Tunai atau Bank Operasional.
- Transaksi keuangan harus konsisten dan tidak boleh menghasilkan jurnal ganda.
- Jurnal yang sudah tercatat tidak boleh diubah sembarangan.

## 10. Aturan Penghapusan dan Perubahan Data

- Data transaksi keuangan tidak boleh dihapus sembarangan.
- Hindari hard delete pada transaksi yang sudah memiliki jurnal.
- Jika diperlukan koreksi transaksi, gunakan mekanisme pembatalan atau pembalikan jurnal yang dapat ditelusuri.
- Perubahan data pekerjaan tidak boleh merusak riwayat pembayaran.
- Perubahan konfigurasi biaya otomatis tidak boleh mengubah transaksi historis yang sudah tercatat.

## 11. Aturan Validasi

Sistem harus memvalidasi:
- Pelanggan yang dipilih harus tersedia.
- Nominal pembayaran harus sesuai nilai pekerjaan.
- Pekerjaan tidak boleh dibayar lebih dari satu kali.
- Pekerjaan tidak boleh diselesaikan tanpa pembayaran.
- Sumber dana harus valid.
- Bukti transaksi harus memiliki format dan ukuran yang diizinkan.
- Biaya otomatis tidak boleh dibuat dua kali.
- Jurnal harus seimbang.

## 12. Prinsip Utama

Seluruh transaksi dalam SIPKBS harus merepresentasikan kondisi keuangan yang benar-benar terjadi.

Sistem tidak boleh mencatat uang yang belum diterima sebagai pemasukan, tidak boleh mencatat pengeluaran yang belum terjadi sebagai pembayaran, dan tidak boleh menganggap pinjaman sebagai pendapatan.

Jika terdapat kebutuhan yang bertentangan dengan aturan ini, AI Agent wajib meminta klarifikasi sebelum melakukan implementasi.