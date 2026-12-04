<?php

namespace App\Services;

use App\Models\TransaksiPendanaan;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class PendanaanService
{
    private const ADD_CAPITAL = 'Tambahan Modal Pemilik';
    private const RECEIVE_LOAN = 'Penerimaan Pinjaman Bank';
    private const REPAY_LOAN = 'Pembayaran Pokok Pinjaman';

    public function __construct(private readonly JurnalService $jurnalService) {}

    public function store(array $data, UploadedFile $proof): TransaksiPendanaan
    {
        $path = $proof->storeAs(
            'pendanaan/'.now()->format('Y/m'),
            Str::uuid().'.'.$proof->extension(),
            'public',
        );
        if (! $path) {
            throw new RuntimeException('Bukti transaksi gagal disimpan.');
        }

        try {
            return DB::transaction(function () use ($data, $path): TransaksiPendanaan {
                $type = $data['jenis_transaksi'];
                $amount = $data['nominal_transaksi'];
                $cashAccount = $data['kode_akun_kas_bank'];

                if (in_array($type, [self::RECEIVE_LOAN, self::REPAY_LOAN], true)) {
                    $loanAccountId = DB::table('coa')->where('kode_coa', '201')->lockForUpdate()->value('id_coa');
                    if (! $loanAccountId) {
                        throw new RuntimeException('COA 201 Utang Bank tidak ditemukan.');
                    }

                    if ($type === self::REPAY_LOAN) {
                        $balance = DB::table('jurnal_detail')
                            ->where('id_coa', $loanAccountId)
                            ->selectRaw('COALESCE(SUM(nominal_kredit - nominal_debit), 0) AS saldo')
                            ->value('saldo');
                        $balanceCents = (int) round((float) $balance * 100);
                        $amountCents = (int) round((float) $amount * 100);

                        if ($amountCents > $balanceCents) {
                            throw ValidationException::withMessages([
                                'nominal_transaksi' => 'Nominal pembayaran pokok melebihi saldo utang bank yang tersedia (Rp'.number_format(max(0, $balanceCents) / 100, 0, ',', '.').').',
                            ]);
                        }
                    }
                }

                $transaction = TransaksiPendanaan::query()->create([
                    'tanggal_transaksi' => $data['tanggal_transaksi'],
                    'jenis_transaksi' => $type,
                    'nominal_transaksi' => $amount,
                    'kode_akun_kas_bank' => $cashAccount,
                    'keterangan' => $data['keterangan'] ?? null,
                    'bukti_transaksi' => $path,
                ]);

                $description = $data['keterangan'] ?: $type;
                $lines = match ($type) {
                    self::ADD_CAPITAL => [
                        ['coa' => $cashAccount, 'debit' => $amount, 'credit' => 0],
                        ['coa' => '301', 'debit' => 0, 'credit' => $amount],
                    ],
                    self::RECEIVE_LOAN => [
                        ['coa' => $cashAccount, 'debit' => $amount, 'credit' => 0],
                        ['coa' => '201', 'debit' => 0, 'credit' => $amount],
                    ],
                    self::REPAY_LOAN => [
                        ['coa' => '201', 'debit' => $amount, 'credit' => 0],
                        ['coa' => $cashAccount, 'debit' => 0, 'credit' => $amount],
                    ],
                    default => throw new RuntimeException('Jenis transaksi pendanaan tidak didukung.'),
                };

                $this->jurnalService->createBalancedJournal(
                    'id_transaksi_pendanaan',
                    $transaction->id_transaksi_pendanaan,
                    $data['tanggal_transaksi'],
                    $description,
                    $lines,
                );

                return $transaction;
            }, attempts: 3);
        } catch (Throwable $exception) {
            Storage::disk('public')->delete($path);
            throw $exception;
        }
    }
}
