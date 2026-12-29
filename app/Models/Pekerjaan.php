<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

class Pekerjaan extends Model
{
    protected $table = 'pekerjaan';

    protected $primaryKey = 'id_pekerjaan';

    protected $fillable = [
        'kode_pekerjaan',
        'id_pelanggan',
        'tanggal_pekerjaan',
        'alamat_pekerjaan',
        'nilai_jasa',
        'keterangan',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_pekerjaan' => 'date',
            'nilai_jasa' => 'decimal:2',
        ];
    }

    // Satu pekerjaan dimiliki satu pelanggan
    public function pelanggan(): BelongsTo
    {
        return $this->belongsTo(Pelanggan::class, 'id_pelanggan', 'id_pelanggan');
    }

    public function pembayaran(): HasOne
    {
        return $this->hasOne(Pembayaran::class, 'id_pekerjaan', 'id_pekerjaan');
    }

    public function getJenisLayananAttribute(): string
    {
        return 'Jasa Kuras Limbah';
    }

    public static function kodePekerjaanPrefix(CarbonInterface|string $tanggalPekerjaan): string
    {
        $date = $tanggalPekerjaan instanceof CarbonInterface
            ? $tanggalPekerjaan
            : Carbon::parse($tanggalPekerjaan);

        return sprintf('PKJ-%s-', $date->format('Ym'));
    }

    public static function matchesKodePekerjaanForDate(?string $kodePekerjaan, CarbonInterface|string $tanggalPekerjaan): bool
    {
        if ($kodePekerjaan === null || $kodePekerjaan === '') {
            return false;
        }

        $prefix = static::kodePekerjaanPrefix($tanggalPekerjaan);

        return preg_match('/^'.preg_quote($prefix, '/').'\d{3,}$/', $kodePekerjaan) === 1;
    }

    public static function generateKodePekerjaan(CarbonInterface|string $tanggalPekerjaan, ?int $ignorePekerjaanId = null): string
    {
        $prefix = static::kodePekerjaanPrefix($tanggalPekerjaan);

        $existingCodes = static::query()
            ->where('kode_pekerjaan', 'like', $prefix.'%')
            ->when($ignorePekerjaanId !== null, fn ($query) => $query->where('id_pekerjaan', '!=', $ignorePekerjaanId))
            ->lockForUpdate()
            ->pluck('kode_pekerjaan');

        $maxSequence = 0;
        $pattern = '/^'.preg_quote($prefix, '/').'(\d+)$/';

        foreach ($existingCodes as $code) {
            if (preg_match($pattern, (string) $code, $matches) === 1) {
                $maxSequence = max($maxSequence, (int) $matches[1]);
            }
        }

        return sprintf('%s%03d', $prefix, $maxSequence + 1);
    }
}
