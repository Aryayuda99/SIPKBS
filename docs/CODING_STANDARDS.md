# CODING STANDARDS — SIPKBS

## 1. Tujuan

Dokumen ini menetapkan standar penulisan kode dalam pengembangan Sistem Informasi Pengelolaan Keuangan Bali Sunaran (SIPKBS).

Standar ini berlaku untuk seluruh developer dan AI Agent yang berkontribusi dalam project.

Tujuan:
- Menjaga konsistensi kode.
- Mempermudah proses kolaborasi.
- Memudahkan proses debugging dan maintenance.
- Mengurangi duplikasi kode.
- Mencegah perubahan yang merusak fitur lain.

## 2. Teknologi dan Lingkungan

Teknologi utama:
- PHP 8.5.6.
- Laravel 13.
- MySQL.
- Laravel Blade.
- Bootstrap.
- JavaScript.
- Git dan GitHub.

Gunakan versi dependency yang sudah ditetapkan dalam repository. Jangan memperbarui versi framework atau dependency utama tanpa persetujuan Project Manager.

## 3. Standar Penulisan PHP

Ketentuan:
- Gunakan standar PSR-12 jika sesuai dengan struktur Laravel.
- Gunakan indentasi 4 spasi.
- Gunakan nama variabel yang deskriptif.
- Gunakan nama fungsi yang menggambarkan tugasnya.
- Hindari fungsi yang terlalu panjang dan memiliki banyak tanggung jawab.
- Gunakan type declaration jika sesuai.
- Hindari duplikasi kode.
- Gunakan komentar hanya ketika diperlukan untuk menjelaskan logika yang tidak jelas.

Contoh:

```php
public function store(Request $request)
{
    // Validasi input pekerjaan
    $validated = $request->validate([
        'customer_id' => ['required', 'exists:customers,id'],
        'amount' => ['required', 'numeric', 'min:0'],
    ]);

    // Proses penyimpanan pekerjaan
}
```

## 4. Standar Penamaan

Gunakan konvensi penamaan Laravel.

| Komponen | Standar | Contoh |
|---|---|---|
| Model | PascalCase, singular | Customer |
| Controller | PascalCase + Controller | CustomerController |
| Migration | snake_case | create_customers_table |
| Database Table | snake_case, plural | customers |
| Column | snake_case | customer_id |
| Function | camelCase | calculateTotal |
| Variable | camelCase | customerName |
| Constant | UPPER_SNAKE_CASE | MAX_FILE_SIZE |
| Blade View | snake_case | customer/index.blade.php |
| Route Name | dot notation | customers.index |

Nama tabel dan kolom harus mengikuti struktur database aktual. Jangan mengubah konvensi yang sudah digunakan di repository tanpa alasan teknis.

## 5. Standar Struktur Laravel

Gunakan struktur bawaan Laravel selama masih memadai.

Lokasi utama:
- `app/Models/` untuk Model.
- `app/Http/Controllers/` untuk Controller.
- `app/Http/Requests/` untuk Form Request jika diperlukan.
- `app/Services/` untuk logika bisnis kompleks jika diperlukan.
- `database/migrations/` untuk Migration.
- `database/seeders/` untuk Seeder.
- `resources/views/` untuk Blade View.
- `routes/web.php` untuk route aplikasi.
- `public/` untuk aset publik.

Ketentuan:
- Jangan menumpuk seluruh logika aplikasi di Controller.
- Jangan menempatkan logika bisnis penting hanya di Blade.
- Gunakan Service Class jika proses memiliki tanggung jawab bisnis kompleks atau digunakan kembali.
- Jangan membuat folder atau lapisan tambahan tanpa kebutuhan yang jelas.

## 6. Standar Controller

Controller bertanggung jawab menangani request dan mengatur alur proses.

Ketentuan:
- Satu Controller sebaiknya menangani satu kelompok fitur.
- Gunakan validasi sebelum memproses input.
- Hindari query dan logika akuntansi kompleks yang berlebihan di Controller.
- Gunakan redirect dan response yang konsisten.
- Tangani error dengan tepat.
- Jangan menampilkan informasi sensitif kepada pengguna.

## 7. Standar Model dan Eloquent

Ketentuan:
- Gunakan Eloquent ORM untuk interaksi database jika sesuai.
- Definisikan relasi antar Model secara jelas.
- Tentukan atribut yang boleh diisi secara mass assignment.
- Gunakan casting untuk tipe data yang sesuai.
- Hindari query berulang yang tidak diperlukan.
- Perhatikan potensi masalah N+1 dengan eager loading.
- Jangan mengasumsikan nama tabel atau foreign key tanpa memeriksa migration.

## 8. Standar Database dan Migration

Ketentuan:
- Setiap perubahan struktur database wajib menggunakan Migration.
- Nama migration harus menjelaskan perubahan yang dilakukan.
- Gunakan foreign key sesuai relasi yang benar.
- Gunakan index pada kolom yang memang membutuhkan optimasi pencarian atau relasi.
- Gunakan unique constraint untuk data yang harus unik.
- Jangan menghapus migration yang sudah digunakan bersama tim secara sembarangan.
- Jangan menjalankan `migrate:fresh` atau `db:wipe` tanpa persetujuan.
- Jangan menyimpan data rahasia dalam Seeder.

Semua perubahan database harus mempertimbangkan dampaknya terhadap data dan anggota tim lainnya.

## 9. Standar Transaksi Keuangan

Karena SIPKBS merupakan sistem pengelolaan keuangan, seluruh proses keuangan harus memiliki validasi dan pengamanan tambahan.

Ketentuan:
- Gunakan `DB::transaction()` untuk proses yang melibatkan beberapa perubahan database yang harus berhasil atau gagal bersama.
- Pastikan jurnal debit dan kredit seimbang.
- Cegah duplikasi pembayaran dan biaya otomatis.
- Gunakan sumber transaksi yang jelas.
- Gunakan validasi backend.
- Jangan menghitung saldo berdasarkan input frontend.
- Jangan menghapus transaksi keuangan yang sudah diposting secara langsung.
- Pertahankan riwayat koreksi transaksi.

Contoh:

```php
DB::transaction(function () use ($validated) {
    // Simpan transaksi
    // Simpan detail terkait
    // Buat jurnal
});
```

## 10. Standar Blade dan Frontend

Ketentuan:
- Gunakan Blade untuk menyusun tampilan.
- Gunakan Bootstrap sebagai framework styling utama.
- Pisahkan layout, komponen, dan halaman sesuai kebutuhan.
- Gunakan nama file yang deskriptif.
- Hindari menulis logika bisnis di dalam Blade.
- Gunakan CSRF protection pada form.
- Tampilkan validasi dan pesan error dengan jelas.
- Pastikan tampilan dapat digunakan pada ukuran layar yang berbeda.
- Gunakan JavaScript hanya jika dibutuhkan.

## 11. Standar Keamanan

Ketentuan:
- Jangan pernah mengunggah `.env` ke GitHub.
- Jangan menuliskan password, token, API key, atau kredensial di source code.
- Validasi seluruh input pengguna di backend.
- Gunakan autentikasi untuk halaman internal.
- Terapkan proteksi CSRF pada form yang sesuai.
- Gunakan mekanisme penyimpanan file Laravel.
- Batasi jenis dan ukuran file upload.
- Jangan mempercayai data nominal atau hak akses dari frontend.
- Hindari menampilkan detail error internal kepada pengguna pada production.
- Jangan menonaktifkan middleware atau proteksi keamanan tanpa alasan yang jelas.

## 12. Standar Error Handling

Ketentuan:
- Gunakan exception handling sesuai kebutuhan.
- Berikan pesan error yang mudah dipahami pengguna.
- Catat error teknis melalui Laravel logging.
- Jangan mengabaikan exception secara diam-diam.
- Gunakan database transaction untuk menjaga konsistensi proses.
- Jangan menampilkan stack trace atau informasi sensitif pada halaman pengguna.

## 13. Standar Git dan GitHub

Ketentuan:
- Gunakan branch untuk mengembangkan fitur atau memperbaiki bug.
- Jangan mengerjakan perubahan langsung di branch utama tanpa kesepakatan tim.
- Gunakan commit message yang jelas.
- Lakukan pull sebelum memulai pekerjaan agar kode tetap terbaru.
- Periksa perubahan sebelum commit.
- Jangan commit `.env`, file cache, atau file rahasia.
- Perubahan migration harus dikomunikasikan kepada tim.
- Lakukan review sebelum menggabungkan perubahan ke branch utama.

Contoh commit message:

```text
feat: add customer management
fix: correct payment validation
refactor: simplify journal service
docs: update database design
style: improve dashboard layout
```

Pembagian tanggung jawab:
- Yuda: Project Manager.
- Jesen: UI/UX dan Frontend.
- Komang: Backend dan Database.

Pembagian tugas tidak membatasi anggota untuk membantu bagian lain, tetapi perubahan harus tetap dikomunikasikan agar tidak terjadi konflik.

## 14. Standar Testing

Ketentuan:
- Buat pengujian untuk logika bisnis yang penting.
- Uji validasi input.
- Uji relasi database.
- Uji proses pembayaran.
- Uji biaya otomatis.
- Uji jurnal debit dan kredit.
- Uji pembatalan transaksi.
- Uji hak akses Admin.
- Jalankan pengujian sebelum perubahan digabungkan ke branch utama.

Gunakan fasilitas testing Laravel sesuai kebutuhan dan struktur project aktual.

## 15. Instruksi untuk AI Agent

Sebelum menulis atau mengubah kode:

1. Baca `AGENTS.md`.
2. Baca dokumentasi project yang relevan.
3. Periksa file yang sudah ada sebelum membuat file baru.
4. Ikuti konvensi kode repository.
5. Jangan membuat duplikasi Model, Controller, Service, atau komponen.
6. Jangan mengubah fitur lain di luar ruang lingkup tugas.
7. Jangan menghapus kode yang sudah ada tanpa alasan.
8. Jangan mengubah migration atau database tanpa memahami dampaknya.
9. Jangan mengubah aturan bisnis dan akuntansi tanpa persetujuan Project Manager.
10. Jelaskan file yang dibuat atau diubah setelah menyelesaikan tugas.

Jika terdapat ketidakjelasan, periksa implementasi aktual dan tanyakan kepada Project Manager sebelum mengambil keputusan yang berdampak besar.

## 16. Pemeliharaan Dokumentasi

Dokumentasi ini harus diperbarui apabila:
- Teknologi utama berubah.
- Konvensi penamaan berubah.
- Struktur folder berubah.
- Prosedur Git berubah.
- Standar keamanan berubah.
- Standar pengujian berubah.

Seluruh developer dan AI Agent wajib mengikuti standar ini selama pengembangan SIPKBS.