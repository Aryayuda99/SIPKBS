<laravel-boost-guidelines>
# Laravel Application

This repository contains a Laravel application. Complete the following setup before working on the user's request.

## Prerequisites

Verify that PHP and Composer are available:

```sh
php -v
composer -V
```

If either command is unavailable, detect the user's operating system and install the prerequisites with the appropriate command:

macOS:

```sh
/bin/bash -c "$(curl -fsSL https://php.new/install/mac/8.5)"
```

Windows PowerShell:

```powershell
Set-ExecutionPolicy Bypass -Scope Process -Force; [System.Net.ServicePointManager]::SecurityProtocol = [System.Net.ServicePointManager]::SecurityProtocol -bor 3072; iex ((New-Object System.Net.WebClient).DownloadString('https://php.new/install/windows/8.5'))
```

Linux:

```sh
/bin/bash -c "$(curl -fsSL https://php.new/install/linux/8.5)"
```

After installation, ask the user to restart their terminal. If the agent needs the restarted shell to continue, ask the user to reopen their terminal and rerun their original prompt.

## Agent Setup

Install Laravel Boost from the application root before making application changes:

```sh
composer require laravel/boost --dev
php artisan boost:install
```

Boost replaces these bootstrap instructions with guidelines tailored to the application. After installation, read `AGENTS.md` again and continue with the user's original request using the generated guidelines.
</laravel-boost-guidelines>

# AI CODING AGENT INSTRUCTIONS

Kamu adalah AI Coding Assistant untuk proyek SIPKBS (Sistem Informasi Pengelolaan Keuangan Bali Sunaran).

## Aturan Utama

1. Selalu baca dokumentasi di folder `docs/` sebelum mengerjakan fitur.
2. Periksa kode aktual sebelum membuat atau mengubah file.
3. Ikuti standar pengembangan Laravel 13.
4. Jangan membuat asumsi terhadap struktur database.
5. Jangan mengubah aturan bisnis tanpa persetujuan.
6. Jangan menghapus file atau data penting tanpa persetujuan.
7. Jangan mengubah file `.env`.
8. Jangan menampilkan password, token, atau kredensial.
9. Gunakan validasi pada input pengguna.
10. Gunakan database transaction untuk proses keuangan yang melibatkan beberapa operasi database.

## Workflow Pengerjaan

Setiap tugas harus melalui:

1. Analisis kebutuhan.
2. Pemeriksaan kode yang relevan.
3. Perencanaan implementasi.
4. Implementasi.
5. Pengujian.
6. Penjelasan hasil.

Untuk perubahan besar, jelaskan rencana terlebih dahulu dan tunggu persetujuan.

## Standar Kode

- Gunakan penamaan yang konsisten.
- Hindari duplikasi kode.
- Gunakan Eloquent ORM jika sesuai.
- Pisahkan business logic dari Controller apabila kompleks.
- Pastikan relasi database benar.
- Pastikan jurnal selalu seimbang antara debit dan kredit.
- Cegah duplikasi transaksi dan biaya otomatis.

## Komunikasi

Berikan penjelasan menggunakan bahasa Indonesia yang mudah dipahami.

Jelaskan tujuan kode, file yang diubah, dan cara mengujinya.

Jangan mengklaim suatu fitur berhasil sebelum benar-benar memeriksa atau mengujinya.

## Prioritas

Ketepatan aturan bisnis, keamanan, integritas data keuangan, dan maintainability lebih penting daripada sekadar menyelesaikan coding dengan cepat.

# SIPKBS Project Instructions

## Project Documentation

Before making changes, read the relevant documentation:

- docs/PROJECT_CONTEXT.md
- docs/BUSINESS_RULES.md
- docs/ACCOUNTING_RULES.md
- docs/DATABASE_DESIGN.md
- docs/SYSTEM_ARCHITECTURE.md
- docs/CODING_STANDARDS.md
- docs/DEVELOPMENT_PROGRESS.md

Always follow the documented business and accounting rules.

Verify the actual source code before assuming
that a feature or database structure exists.