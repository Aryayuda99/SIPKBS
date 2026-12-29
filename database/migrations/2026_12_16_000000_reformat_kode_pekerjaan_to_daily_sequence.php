<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            $works = DB::table('pekerjaan')
                ->select(['id_pekerjaan', 'kode_pekerjaan', 'tanggal_pekerjaan'])
                ->orderBy('tanggal_pekerjaan')
                ->orderBy('id_pekerjaan')
                ->get();

            if ($works->isEmpty()) {
                return;
            }

            $countersByPrefix = [];
            $changes = [];

            foreach ($works as $work) {
                $date = Carbon::parse($work->tanggal_pekerjaan);
                $prefix = sprintf('PKJ-%s-%s', $date->format('Y'), $date->format('md'));
                $countersByPrefix[$prefix] = ($countersByPrefix[$prefix] ?? 0) + 1;
                $newCode = sprintf('%s%03d', $prefix, $countersByPrefix[$prefix]);

                if ((string) $work->kode_pekerjaan !== $newCode) {
                    $changes[] = [
                        'id' => (int) $work->id_pekerjaan,
                        'old_code' => (string) $work->kode_pekerjaan,
                        'new_code' => $newCode,
                    ];
                }
            }

            if ($changes === []) {
                return;
            }

            // Fase 1: gunakan kode sementara unik agar tidak terjadi bentrok constraint unique saat penukaran.
            foreach ($changes as $change) {
                DB::table('pekerjaan')
                    ->where('id_pekerjaan', $change['id'])
                    ->update(['kode_pekerjaan' => 'TMP-'.$change['id']]);
            }

            // Fase 2: terapkan kode pekerjaan baru dan sinkronkan keterangan jurnal terkait.
            foreach ($changes as $change) {
                DB::table('pekerjaan')
                    ->where('id_pekerjaan', $change['id'])
                    ->update(['kode_pekerjaan' => $change['new_code']]);

                $paymentIds = DB::table('pembayaran')
                    ->where('id_pekerjaan', $change['id'])
                    ->pluck('id_pembayaran');

                if ($paymentIds->isEmpty()) {
                    continue;
                }

                $journals = DB::table('jurnal_umum')
                    ->select(['id_jurnal', 'keterangan'])
                    ->whereIn('id_pembayaran', $paymentIds)
                    ->get();

                $journalIds = [];

                foreach ($journals as $journal) {
                    $journalIds[] = (int) $journal->id_jurnal;

                    if (is_string($journal->keterangan) && str_contains($journal->keterangan, $change['old_code'])) {
                        DB::table('jurnal_umum')
                            ->where('id_jurnal', $journal->id_jurnal)
                            ->update([
                                'keterangan' => str_replace($change['old_code'], $change['new_code'], $journal->keterangan),
                            ]);
                    }
                }

                if ($journalIds === []) {
                    continue;
                }

                $journalDetails = DB::table('jurnal_detail')
                    ->select(['id_jurnal_detail', 'keterangan'])
                    ->whereIn('id_jurnal', $journalIds)
                    ->get();

                foreach ($journalDetails as $detail) {
                    if (is_string($detail->keterangan) && str_contains($detail->keterangan, $change['old_code'])) {
                        DB::table('jurnal_detail')
                            ->where('id_jurnal_detail', $detail->id_jurnal_detail)
                            ->update([
                                'keterangan' => str_replace($change['old_code'], $change['new_code'], $detail->keterangan),
                            ]);
                    }
                }
            }
        });
    }

    public function down(): void
    {
        // Normalisasi kode pekerjaan lama bersifat satu arah untuk menjaga konsistensi referensi jurnal.
    }
};
