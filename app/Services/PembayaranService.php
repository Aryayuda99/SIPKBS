<?php

namespace App\Services;

use App\Models\BiayaOtomatisPembayaran;
use App\Models\JurnalUmum;
use App\Models\Pekerjaan;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class PembayaranService
{
    private const COSTS = [
        'Upah Pekerja' => ['coa' => '501', 'submitted' => '501'],
        'Pembuangan Limbah' => ['coa' => '503', 'submitted' => '503'],
        'Uang Makan' => ['coa' => '502', 'submitted' => '502'],
    ];

    public function store(array $data, UploadedFile $proof): void
    {
        $path = null;

        try {
            $path = $proof->storeAs(
                'pembayaran/'.now()->format('Y/m'),
                Str::uuid().'.'.$proof->extension(),
                'public',
            );
            if (! $path) {
                throw new RuntimeException('Bukti pembayaran gagal disimpan.');
            }

            DB::transaction(function () use ($data, $path): void {
                $work = Pekerjaan::query()
                    ->whereKey($data['pekerjaan_id'])
                    ->lockForUpdate()
                    ->firstOrFail();

                if (strtolower($work->status) !== 'dipesan' || $work->pembayaran()->exists()) {
                    throw ValidationException::withMessages([
                        'pekerjaan_id' => 'Pekerjaan ini sudah selesai atau sudah memiliki pembayaran.',
                    ]);
                }

                if ((int) round((float) $data['nominal_pembayaran'] * 100) !== (int) round((float) $work->nilai_jasa * 100)) {
                    throw ValidationException::withMessages([
                        'nominal_pembayaran' => 'Nominal pembayaran harus sama dengan nilai jasa pekerjaan.',
                    ]);
                }

                $payment = $work->pembayaran()->create([
                    'tanggal_pembayaran' => $data['tanggal_pembayaran'],
                    'nominal_pembayaran' => $work->nilai_jasa,
                    'metode_pembayaran' => $data['kode_akun_penerimaan'] === '101' ? 'Tunai' : 'Transfer',
                    'kode_akun_penerimaan' => $data['kode_akun_penerimaan'],
                    'bukti_pembayaran' => $path,
                    'keterangan' => $data['keterangan'] ?? null,
                ]);

                $paymentJournal = $this->createJournal(
                    'id_pembayaran',
                    $payment->id_pembayaran,
                    $data['tanggal_pembayaran'],
                    'Penerimaan pembayaran pekerjaan '.$work->kode_pekerjaan,
                    [
                        ['coa' => $data['kode_akun_penerimaan'], 'debit' => $work->nilai_jasa, 'credit' => 0],
                        ['coa' => '401', 'debit' => 0, 'credit' => $work->nilai_jasa],
                    ],
                );

                foreach (self::COSTS as $name => $definition) {
                    $submitted = $data['biaya'][$definition['submitted']];
                    $cost = $payment->biayaOtomatis()->create([
                        'jenis_biaya' => $name,
                        'nominal_biaya' => $submitted['nominal'],
                        'kode_akun_pengeluaran' => $submitted['akun'],
                    ]);

                    if ((float) $submitted['nominal'] > 0) {
                        $this->createJournal(
                            'id_biaya_otomatis',
                            $cost->id_biaya_otomatis,
                            $data['tanggal_pembayaran'],
                            'Biaya otomatis '.$name.' pekerjaan '.$work->kode_pekerjaan,
                            [
                                ['coa' => $definition['coa'], 'debit' => $submitted['nominal'], 'credit' => 0],
                                ['coa' => $submitted['akun'], 'debit' => 0, 'credit' => $submitted['nominal']],
                            ],
                        );
                    }
                }

                $debitCents = (int) round((float) $paymentJournal->details()->sum('nominal_debit') * 100);
                $creditCents = (int) round((float) $paymentJournal->details()->sum('nominal_kredit') * 100);
                if ($debitCents !== $creditCents) {
                    throw new RuntimeException('Jurnal penerimaan tidak seimbang.');
                }

                $work->update(['status' => 'Selesai']);
            }, attempts: 3);
        } catch (Throwable $exception) {
            if ($path !== null) {
                Storage::disk('public')->delete($path);
            }

            throw $exception;
        }
    }

    private function createJournal(string $sourceColumn, int $sourceId, string $date, string $description, array $lines): JurnalUmum
    {
        $journal = JurnalUmum::query()->create([
            'nomor_jurnal' => 'JRN-'.now()->format('YmdHis').'-'.Str::upper(Str::random(6)),
            'tanggal_jurnal' => $date,
            'keterangan' => $description,
            $sourceColumn => $sourceId,
        ]);

        foreach ($lines as $line) {
            $journal->details()->create([
                'id_coa' => DB::table('coa')->where('kode_coa', $line['coa'])->value('id_coa')
                    ?? throw new RuntimeException('COA '.$line['coa'].' tidak ditemukan.'),
                'nominal_debit' => $line['debit'],
                'nominal_kredit' => $line['credit'],
                'keterangan' => $description,
            ]);
        }

        $debitCents = (int) round(array_sum(array_column($lines, 'debit')) * 100);
        $creditCents = (int) round(array_sum(array_column($lines, 'credit')) * 100);
        if ($debitCents !== $creditCents) {
            throw new RuntimeException('Jurnal '.$description.' tidak seimbang.');
        }

        return $journal;
    }
}
