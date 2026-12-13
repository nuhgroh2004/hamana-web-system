<?php

namespace App\Services\Payroll;

use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\CellAlignment;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Options;
use OpenSpout\Writer\XLSX\Writer;

class TemplateLainLainService
{
    /**
     * Buat berkas XLSX kosong berisi judul kolom import tunjangan lain-lain.
     */
    public function handle(): string
    {
        $path = tempnam(sys_get_temp_dir(), 'lain-lain-template-');
        abort_if($path === false, 500);
        @unlink($path);
        $path .= '.xlsx';

        $options = new Options;
        $options->DEFAULT_ROW_HEIGHT = 18;

        $headers = [
            'NIK',
            'Nama Karyawan',
            'Bulan',
            'Tahun',
            'Project (Rp)',
            'Kompensasi (Rp)',
            'Others (Rp)',
            'THR (Rp)',
            'Bonus (Rp)',
            'Ket Project',
            'Ket Kompensasi',
            'Ket Others',
            'Ket THR',
            'Ket Bonus',
        ];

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
        $writer->close();

        return $path;
    }
}
