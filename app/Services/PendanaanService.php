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
    public const ADD_CAPITAL = 'Tambahan Modal Pemilik';

    public const RECEIVE_LOAN = 'Penerimaan Pinjaman Bank';

    public const REPAY_LOAN = 'Pembayaran Pokok Pinjaman';

    public const PAY_INTEREST = 'Pembayaran Bunga Pinjaman';

    public const ALLOWED_TYPES = [
        self::ADD_CAPITAL,
        self::RECEIVE_LOAN,
        self::REPAY_LOAN,
        self::PAY_INTEREST,
    ];

    public function __construct(
        private readonly JurnalService $jurnalService,
        private readonly SaldoKasBankService $saldoKasBankService
    ) {}

    public static function normalizeType(string $type): string
    {
        return match (trim($type)) {
            'Tambahan Modal' => self::ADD_CAPITAL,
            'Penerimaan Pinjaman' => self::RECEIVE_LOAN,
            'Pembayaran Pokok' => self::REPAY_LOAN,
            'Pembayaran Bunga' => self::PAY_INTEREST,
            default => trim($type),
        };
    }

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
                $type = self::normalizeType((string) $data['jenis_transaksi']);
                $amount = $data['nominal_transaksi'];
                $cashAccount = (string) $data['kode_akun_kas_bank'];
                $accountsToLock = [$cashAccount];

                if (in_array($type, [self::RECEIVE_LOAN, self::REPAY_LOAN], true)) {
                    $accountsToLock[] = '201';
                }

                $balances = $this->saldoKasBankService->lockBalances($accountsToLock);
                $amountCents = SaldoKasBankService::toCents($amount);

                if ($amountCents <= 0) {
                    throw ValidationException::withMessages([
                        'nominal_transaksi' => 'Nominal transaksi harus lebih besar dari nol.',
                    ]);
                }

                if ($type === self::REPAY_LOAN) {
                    $loanBalanceCents = -$balances['201']['saldo_sen'];
                    if ($amountCents > $loanBalanceCents) {
                        throw ValidationException::withMessages([
                            'nominal_transaksi' => 'Nominal pembayaran pokok melebihi saldo Utang Bank yang tersedia (Rp'.SaldoKasBankService::formatCents($loanBalanceCents).').',
                        ]);
                    }

                    $this->saldoKasBankService->assertSufficient(
                        $balances,
                        $cashAccount,
                        $amountCents,
                        field: 'nominal_transaksi'
                    );
                }

                if ($type === self::PAY_INTEREST) {
                    $this->saldoKasBankService->assertSufficient(
                        $balances,
                        $cashAccount,
                        $amountCents,
                        field: 'nominal_transaksi'
                    );
                }

                $transaction = TransaksiPendanaan::query()->create([
                    'tanggal_transaksi' => $data['tanggal_transaksi'],
                    'jenis_transaksi' => $type,
                    'nominal_transaksi' => $amount,
                    'kode_akun_kas_bank' => $cashAccount,
                    'keterangan' => $data['keterangan'] ?? null,
                    'bukti_transaksi' => $path,
                ]);

                $description = ! empty($data['keterangan']) ? (string) $data['keterangan'] : $type;
                $lines = match ($type) {
                    self::ADD_CAPITAL => [
                        ['coa' => $cashAccount, 'debit' => $amount, 'credit' => 0, 'keterangan' => $description],
                        ['coa' => '301', 'debit' => 0, 'credit' => $amount, 'keterangan' => $description],
                    ],
                    self::RECEIVE_LOAN => [
                        ['coa' => $cashAccount, 'debit' => $amount, 'credit' => 0, 'keterangan' => $description],
                        ['coa' => '201', 'debit' => 0, 'credit' => $amount, 'keterangan' => $description],
                    ],
                    self::REPAY_LOAN => [
                        ['coa' => '201', 'debit' => $amount, 'credit' => 0, 'keterangan' => $description],
                        ['coa' => $cashAccount, 'debit' => 0, 'credit' => $amount, 'keterangan' => $description],
                    ],
                    self::PAY_INTEREST => [
                        ['coa' => '502', 'debit' => $amount, 'credit' => 0, 'keterangan' => $description],
                        ['coa' => $cashAccount, 'debit' => 0, 'credit' => $amount, 'keterangan' => $description],
                    ],
                    default => throw new RuntimeException('Jenis transaksi pendanaan tidak didukung.'),
                };

                $this->jurnalService->createJournal(
                    sumberTransaksi: 'Pendanaan',
                    sumberTransaksiId: $transaction->id_transaksi_pendanaan,
                    date: $data['tanggal_transaksi'],
                    description: $description,
                    lines: $lines,
                    jenisJurnal: 'Utama',
                    legacyForeignKeys: [
                        'id_transaksi_pendanaan' => $transaction->id_transaksi_pendanaan,
                    ],
                );

                return $transaction;
            }, attempts: 3);
        } catch (Throwable $exception) {
            Storage::disk('public')->delete($path);
            throw $exception;
        }
    }
}
