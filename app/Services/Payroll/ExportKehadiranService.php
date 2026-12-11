<?php

namespace App\Services\Payroll;

use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\CellAlignment;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Options;
use OpenSpout\Writer\XLSX\Writer;

class ExportKehadiranService
{
    public function __construct(private readonly GetKehadiranService $getKehadiran) {}

    /**
     * Buat berkas XLSX berisi data tabel kehadiran pada satu periode.
     * Berkas ini juga dipakai sebagai template import.
     */
    public function handle(int $bulan, int $tahun): string
    {
        $path = tempnam(sys_get_temp_dir(), 'kehadiran-');
        abort_if($path === false, 500);
        @unlink($path);
        $path .= '.xlsx';

        $options = new Options;
        $options->DEFAULT_ROW_HEIGHT = 18;

        $headers = ['NIK', 'Nama Karyawan', 'Jabatan', 'Jumlah Kehadiran'];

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

        foreach ($this->getKehadiran->handle($bulan, $tahun)['data'] as $row) {
            $writer->addRow(Row::fromValues([
                $row['nik'],
                $row['nama'],
                $row['jabatan'],
                $row['jumlah'],
            ]));
        }

        $writer->close();

        return $path;
    }
}
