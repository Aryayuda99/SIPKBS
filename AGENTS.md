<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.4. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain—don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If a frontend change doesn't show in the UI or you get a "Unable to locate file in Vite manifest" error, run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Use `search-docs` before changes that depend on Laravel ecosystem APIs, behavior, configuration, or version-specific syntax. Skip it for copy-only edits and other changes where package documentation is irrelevant. Reuse sufficient results already in context instead of searching again.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists, including path-scoped framework guidelines under `.ai/rules/boost`. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.
- Activate the `deploying-to-cloud` skill whenever deploying to Laravel Cloud, configuring Cloud environments or resources, using the Cloud CLI, or troubleshooting Cloud deployments.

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
