<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BuktiTransaksiStorage
{
    public const PRIVATE_DISK = 'local';

    public const LEGACY_PUBLIC_DISK = 'public';

    public function store(UploadedFile $file, string $directory): string
    {
        $path = $file->storeAs(
            trim($directory, '/').'/'.now()->format('Y/m'),
            Str::uuid().'.'.$file->extension(),
            self::PRIVATE_DISK,
        );

        if (! $path) {
            throw new RuntimeException('Bukti transaksi gagal disimpan.');
        }

        return $path;
    }

    public function delete(?string $path): void
    {
        if (! is_string($path) || $path === '' || str_contains($path, '..')) {
            return;
        }

        if (Storage::disk(self::PRIVATE_DISK)->exists($path)) {
            Storage::disk(self::PRIVATE_DISK)->delete($path);
        }

        if (Storage::disk(self::LEGACY_PUBLIC_DISK)->exists($path)) {
            Storage::disk(self::LEGACY_PUBLIC_DISK)->delete($path);
        }
    }

    public function response(?string $path, string $allowedPrefix): StreamedResponse
    {
        abort_unless(
            is_string($path) && str_starts_with($path, $allowedPrefix) && ! str_contains($path, '..'),
            404
        );

        $disk = $this->resolveDisk($path);
        abort_if($disk === null, 404);

        return Storage::disk($disk)->response($path, basename($path), [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function resolveDisk(string $path): ?string
    {
        if (Storage::disk(self::PRIVATE_DISK)->exists($path)) {
            return self::PRIVATE_DISK;
        }

        if (Storage::disk(self::LEGACY_PUBLIC_DISK)->exists($path)) {
            return self::LEGACY_PUBLIC_DISK;
        }

        return null;
    }
}
