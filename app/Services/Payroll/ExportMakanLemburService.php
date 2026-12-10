<?php

namespace App\Services\Payroll;

use App\Models\MealAllowance;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\CellAlignment;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Options;
use OpenSpout\Writer\XLSX\Writer;

class ExportMakanLemburService
{
    /**
     * Buat berkas XLSX data makan lembur.
     */
    public function handle(): string
    {
        $path = tempnam(sys_get_temp_dir(), 'makan-lembur-');
        abort_if($path === false, 500);
        @unlink($path);
        $path .= '.xlsx';

        $options = new Options;
        $options->DEFAULT_ROW_HEIGHT = 18;

        $headers = ['NIK', 'Nama Karyawan', 'Jabatan', 'Bulan', 'Tahun', 'Jumlah', 'Tgl. Input'];

        foreach ($headers as $index => $header) {
            $options->setColumnWidth(max(10, min(32, mb_strlen($header) + 4)), $index + 1);
        }

        $headerStyle = (new Style)
            ->setFontBold()
            ->setFontColor('FFFFFF')
            ->setBackgroundColor('004098')
            ->setCellAlignment(CellAlignment::CENTER)
            ->setShouldWrapText();

        $writer = new Writer($options);
        $writer->openToFile($path);
        $writer->addRow(Row::fromValues($headers, $headerStyle));

        MealAllowance::query()
            ->with('employee:id,nik,nama,jabatan')
            ->orderByDesc('tahun')
            ->orderByDesc('bulan')
            ->orderBy('employee_id')
            ->chunk(500, function ($rows) use ($writer) {
                foreach ($rows as $row) {
                    $writer->addRow(Row::fromValues([
                        $row->employee?->nik,
                        $row->employee?->nama,
                        $row->employee?->jabatan,
                        $row->bulan,
                        $row->tahun,
                        (float) $row->jumlah,
                        $row->created_at?->format('Y-m-d H:i:s'),
                    ]));
                }
            });

        $writer->close();

        return $path;
    }
}
