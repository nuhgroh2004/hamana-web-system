<?php

namespace App\Services\Payroll;

use App\Models\Employee;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\CellAlignment;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Options;
use OpenSpout\Writer\XLSX\Writer;

class ExportPayrollPegawaiService
{
    /**
     * Buat berkas XLSX data payroll semua pegawai.
     */
    public function handle(): string
    {
        $path = tempnam(sys_get_temp_dir(), 'payroll-');
        abort_if($path === false, 500);
        @unlink($path);
        $path .= '.xlsx';

        $options = new Options;
        $options->DEFAULT_ROW_HEIGHT = 18;

        $headers = [
            'NIK',
            'Nama',
            'Gol. BPJS',
            'Gaji Pokok',
            'Profesional/Keahlian',
            'Position/Jabatan',
            'External PR Allowance',
            'Add Job',
            'Transport/Day',
            'Lunch/Day',
            'Performance',
            'Dependent 1',
            'Dependent 2',
            'Dependent 3',
        ];

        foreach ($headers as $index => $header) {
            $options->setColumnWidth(max(12, min(32, mb_strlen($header) + 4)), $index + 1);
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

        Employee::query()
            ->forDataPegawai()
            ->with('payroll')
            ->orderBy('nama')
            ->chunk(500, function ($employees) use ($writer) {
                foreach ($employees as $employee) {
                    $payroll = $employee->payroll;

                    $writer->addRow(Row::fromValues([
                        $employee->nik,
                        $employee->nama,
                        $payroll?->golongan_bpjs,
                        $payroll?->gaji_pokok,
                        $payroll?->tunjangan_profesional,
                        $payroll?->tunjangan_jabatan,
                        $payroll?->tunjangan_external,
                        $payroll?->add_job,
                        $payroll?->transport_per_hari,
                        $payroll?->makan_per_hari,
                        $payroll?->performance,
                        $payroll?->dependent_1_aktif ? 'Aktif' : 'Tidak aktif',
                        $payroll?->dependent_2_aktif ? 'Aktif' : 'Tidak aktif',
                        $payroll?->dependent_3_aktif ? 'Aktif' : 'Tidak aktif',
                    ]));
                }
            });

        $writer->close();

        return $path;
    }
}
