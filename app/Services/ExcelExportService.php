<?php

namespace App\Services;

use Illuminate\Http\Response;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Options;
use OpenSpout\Writer\XLSX\Writer;
use RuntimeException;
use Throwable;

class ExcelExportService
{
    public const XLSX_CONTENT_TYPE = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';

    /**
     * Membangkitkan file Excel (.xlsx) asli menggunakan OpenSpout dan mengembalikannya sebagai HTTP download.
     *
     * @param  array<int, array{values: array<int, mixed>, type?: 'title'|'meta'|'header'|'section'|'total'|'data'}>  $rows
     */
    public function download(string $filename, string $sheetName, array $rows): Response
    {
        $tempDir = storage_path('app/private/exports');
        if (! is_dir($tempDir) && ! mkdir($tempDir, 0755, true) && ! is_dir($tempDir)) {
            throw new RuntimeException('Direktori sementara ekspor Excel gagal dibuat.');
        }

        $tempPath = $tempDir.DIRECTORY_SEPARATOR.uniqid('sipkbs_', true).'.xlsx';

        $options = new Options(tempFolder: $tempDir);

        $writer = new Writer($options);

        $titleStyle = new Style(fontBold: true, fontSize: 13, fontColor: '1D2D49');
        $metaStyle = new Style(fontItalic: true, fontSize: 10, fontColor: '53637C');
        $headerStyle = new Style(fontBold: true, fontSize: 10, fontColor: '1D2D49', backgroundColor: 'E8F0FE');
        $sectionStyle = new Style(fontBold: true, fontSize: 10, fontColor: '2866DF', backgroundColor: 'F5F8FC');
        $totalStyle = new Style(fontBold: true, fontSize: 10, fontColor: '1D2D49', backgroundColor: 'EEF4FF');
        $dataStyle = new Style(fontSize: 10, fontColor: '243247');

        try {
            $writer->openToFile($tempPath);

            $safeSheetName = preg_replace('/[\\\\\\/?*\\[\\]:]/', ' ', trim($sheetName)) ?: 'Laporan';
            $writer->getCurrentSheet()->setName(mb_substr($safeSheetName, 0, 31));

            foreach ($rows as $rowSpec) {
                $values = $rowSpec['values'];
                $type = $rowSpec['type'] ?? 'data';

                $style = match ($type) {
                    'title' => $titleStyle,
                    'meta' => $metaStyle,
                    'header' => $headerStyle,
                    'section' => $sectionStyle,
                    'total' => $totalStyle,
                    default => $dataStyle,
                };

                $writer->addRow(Row::fromValuesWithStyle($values, $style, detectFormulas: false));
            }

            $writer->close();

            $binary = file_get_contents($tempPath);
            if ($binary === false) {
                throw new RuntimeException('Berkas Excel gagal dibaca.');
            }
        } catch (Throwable $exception) {
            throw $exception;
        } finally {
            if (is_file($tempPath)) {
                @unlink($tempPath);
            }
        }

        return response($binary, 200, [
            'Content-Type' => self::XLSX_CONTENT_TYPE,
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
