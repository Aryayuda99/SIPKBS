<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Coa;
use App\Models\JurnalDetail;
use App\Models\JurnalUmum;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class JurnalController extends Controller
{
    public function index(Request $request)
    {
        $filters = $this->validatedFilters($request);
        $query = $this->filteredDetails($filters);
        $totalDebit = (clone $query)->sum('jurnal_detail.nominal_debit');
        $totalKredit = (clone $query)->sum('jurnal_detail.nominal_kredit');

        $details = (clone $query)
            ->orderByDesc(JurnalUmum::query()
                ->select('tanggal_jurnal')
                ->whereColumn('jurnal_umum.id_jurnal', 'jurnal_detail.id_jurnal'))
            ->orderByDesc('jurnal_detail.id_jurnal')
            ->orderBy('jurnal_detail.id_jurnal_detail')
            ->paginate(15)
            ->withQueryString();

        $details->setCollection($this->presentDetails($details->getCollection()));

        return view('admin.transaksi.jurnal-umum.index', [
            'details' => $details,
            'accounts' => Coa::query()->orderBy('kode_coa')->get(['kode_coa', 'nama_akun']),
            'totalDebit' => $totalDebit,
            'totalKredit' => $totalKredit,
            'filters' => $filters,
        ]);
    }

    public function exportExcel(Request $request): StreamedResponse
    {
        $rows = $this->presentDetails($this->filteredDetails($this->validatedFilters($request))->get());

        return response()->streamDownload(function () use ($rows): void {
            $stream = fopen('php://output', 'w');
            fwrite($stream, "\xEF\xBB\xBF");
            fputcsv($stream, ['Tanggal', 'Nomor Referensi', 'Sumber Transaksi', 'Keterangan', 'Kode Akun', 'Nama Akun', 'Debit', 'Kredit']);

            foreach ($rows as $detail) {
                fputcsv($stream, [
                    $detail->tanggal_label,
                    $detail->referensi,
                    $detail->jurnal?->sumber_transaksi ?? '-',
                    $detail->keterangan_tampil,
                    $detail->coa?->kode_coa,
                    $detail->coa?->nama_tampil ?? $detail->coa?->nama_akun,
                    (float) $detail->nominal_debit,
                    (float) $detail->nominal_kredit,
                ]);
            }

            fclose($stream);
        }, 'jurnal-umum.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function exportPdf(Request $request)
    {
        $details = $this->presentDetails($this->filteredDetails($this->validatedFilters($request))->get());

        return view('admin.transaksi.jurnal-umum.export-pdf', [
            'details' => $details,
            'totalDebit' => $details->sum(fn ($detail) => (float) $detail->nominal_debit),
            'totalKredit' => $details->sum(fn ($detail) => (float) $detail->nominal_kredit),
        ]);
    }

    private function validatedFilters(Request $request): array
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'akun' => ['nullable', 'string', 'max:3', Rule::exists('coa', 'kode_coa')],
            'tanggal_awal' => ['nullable', 'date'],
            'tanggal_akhir' => ['nullable', 'date', 'after_or_equal:tanggal_awal'],
        ]);

        return [
            'search' => $validated['search'] ?? '',
            'akun' => $validated['akun'] ?? '',
            'tanggal_awal' => $validated['tanggal_awal'] ?? '',
            'tanggal_akhir' => $validated['tanggal_akhir'] ?? '',
        ];
    }

    private function filteredDetails(array $filters): Builder
    {
        $query = JurnalDetail::query()
            ->select('jurnal_detail.*')
            ->with(['coa', 'jurnal'])
            ->whereHas('jurnal', function (Builder $journal) use ($filters): void {
                if ($filters['tanggal_awal'] !== '') {
                    $journal->whereDate('tanggal_jurnal', '>=', $filters['tanggal_awal']);
                }
                if ($filters['tanggal_akhir'] !== '') {
                    $journal->whereDate('tanggal_jurnal', '<=', $filters['tanggal_akhir']);
                }
            });

        if ($filters['akun'] !== '') {
            $query->whereHas('coa', fn (Builder $coa) => $coa->where('kode_coa', $filters['akun']));
        }

        $search = trim($filters['search']);
        if ($search !== '') {
            if ($reference = $this->parseReference($search)) {
                $query->whereHas('jurnal', function (Builder $journal) use ($reference): void {
                    $journal->whereDate('tanggal_jurnal', $reference['date'])
                        ->where(function (Builder $sourceMatch) use ($reference): void {
                            $sourceMatch->where($reference['column'], $reference['id'])
                                ->orWhere(function (Builder $unified) use ($reference): void {
                                    $unified->where('sumber_transaksi', $reference['sumber'])
                                        ->where('sumber_transaksi_id', $reference['id']);
                                });
                        });
                });
            } else {
                $like = '%'.$search.'%';
                $query->where(function (Builder $detail) use ($like): void {
                    $detail->where('jurnal_detail.keterangan', 'like', $like)
                        ->orWhereHas('jurnal', fn (Builder $journal) => $journal
                            ->where('nomor_jurnal', 'like', $like)
                            ->orWhere('sumber_transaksi', 'like', $like)
                            ->orWhere('keterangan', 'like', $like))
                        ->orWhereHas('coa', fn (Builder $coa) => $coa
                            ->where('kode_coa', 'like', $like)
                            ->orWhere('nama_akun', 'like', $like));
                });
            }
        }

        return $query;
    }

    private function parseReference(string $search): ?array
    {
        if (! preg_match('/^TRX-(\d{6})-([PCEFT])(\d+)$/i', $search, $matches)) {
            return null;
        }

        try {
            $date = CarbonImmutable::createFromFormat('!ymd', $matches[1]);
        } catch (\Throwable) {
            return null;
        }

        if (! $date || $date->format('ymd') !== $matches[1]) {
            return null;
        }

        $code = strtoupper($matches[2]);

        return [
            'date' => $date->toDateString(),
            'column' => match ($code) {
                'P' => 'id_pembayaran',
                'C' => 'id_biaya_otomatis',
                'E' => 'id_pengeluaran',
                'F' => 'id_transaksi_pendanaan',
                'T' => 'id_transfer_dana',
            },
            'sumber' => match ($code) {
                'P', 'C' => 'Pembayaran',
                'E' => 'Pengeluaran',
                'F' => 'Pendanaan',
                'T' => 'Transfer',
            },
            'id' => (int) $matches[3],
        ];
    }

    private function presentDetails(Collection $details): Collection
    {
        return $details->each(function (JurnalDetail $detail): void {
            $journal = $detail->jurnal;
            $source = match (true) {
                $journal?->jenis_jurnal === 'Biaya Otomatis' => ['C', $journal->sumber_transaksi_id ?? $journal->id_biaya_otomatis],
                $journal?->sumber_transaksi === 'Pembayaran' || (bool) $journal?->id_pembayaran => ['P', $journal->sumber_transaksi_id ?? $journal->id_pembayaran],
                $journal?->sumber_transaksi === 'Pengeluaran' || (bool) $journal?->id_pengeluaran => ['E', $journal->sumber_transaksi_id ?? $journal->id_pengeluaran],
                $journal?->sumber_transaksi === 'Pendanaan' || (bool) $journal?->id_transaksi_pendanaan => ['F', $journal->sumber_transaksi_id ?? $journal->id_transaksi_pendanaan],
                $journal?->sumber_transaksi === 'Transfer' || (bool) $journal?->id_transfer_dana || (bool) $journal?->id_transfer_kas_bank => ['T', $journal->sumber_transaksi_id ?? $journal->id_transfer_dana ?? $journal->id_transfer_kas_bank],
                default => null,
            };
            $date = CarbonImmutable::parse($journal?->tanggal_jurnal);

            $detail->tanggal_label = $date->format('d M Y');
            $detail->referensi = $source
                ? 'TRX-'.$date->format('ymd').'-'.$source[0].str_pad((string) $source[1], 4, '0', STR_PAD_LEFT)
                : ($journal?->nomor_jurnal ?? '—');
            $detail->keterangan_tampil = $detail->keterangan ?: ($journal?->keterangan ?: '—');

            if ($journal?->jenis_jurnal === 'Biaya Otomatis' && ! str_starts_with(strtolower($detail->keterangan_tampil), 'biaya')) {
                $detail->keterangan_tampil = 'Biaya otomatis: '.$detail->keterangan_tampil;
            }
        });
    }
}
