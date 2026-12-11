<?php

namespace App\Services\Payroll;

use App\Models\Lembur;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\CellAlignment;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Options;
use OpenSpout\Writer\XLSX\Writer;

class ExportLemburService
{
    /**
     * Rekap upah lembur per karyawan: gaji total x total overtime / 173.
     */
    public function handle(?string $dari = null, ?string $sampai = null): string
    {
        $path = tempnam(sys_get_temp_dir(), 'lembur-');
        abort_if($path === false, 500);
        @unlink($path);
        $path .= '.xlsx';

        $options = new Options;
        $options->DEFAULT_ROW_HEIGHT = 18;

        $headers = ['NIK', 'Nama Karyawan', 'Jabatan', 'Total Overtime', 'Gaji Total', 'Upah Lembur'];

        foreach ($headers as $index => $header) {
            $options->setColumnWidth(max(10, min(32, mb_strlen($header) + 4)), $index + 1);
        }

        $headerStyle = (new Style)
            ->setFontBold()
            ->setFontColor('FFFFFF')
            ->setBackgroundColor('004098')
            ->setCellAlignment(CellAlignment::CENTER)
            ->setShouldWrapText();

        $rekap = [];

        Lembur::query()
            ->with('employee:id,nik,nama,jabatan', 'employee.payroll')
            ->when($dari, fn ($query) => $query->whereDate('tanggal', '>=', $dari))
            ->when($sampai, fn ($query) => $query->whereDate('tanggal', '<=', $sampai))
            ->get()
            ->each(function (Lembur $row) use (&$rekap) {
                $employee = $row->employee;

                if ($employee === null) {
                    return;
                }

                $id = (string) $employee->id;

                if (! isset($rekap[$id])) {
                    $payroll = $employee->payroll;
                    $gaji = $payroll
                        ? (float) $payroll->gaji_pokok
                            + (float) $payroll->tunjangan_profesional
                            + (float) $payroll->tunjangan_jabatan
                            + (float) $payroll->add_job
                        : 0;

                    $rekap[$id] = [
                        'nik' => $employee->nik,
                        'nama' => $employee->nama,
                        'jabatan' => $employee->jabatan,
                        'overtime' => 0.0,
                        'gaji' => $gaji,
                    ];
                }

                $rekap[$id]['overtime'] += (float) $row->overtime_total;
            });

        usort($rekap, fn (array $a, array $b) => strcmp($a['nama'], $b['nama']));

        $writer = new Writer($options);
        $writer->openToFile($path);
        $writer->addRow(Row::fromValues($headers, $headerStyle));

        foreach ($rekap as $item) {
            $writer->addRow(Row::fromValues([
                $item['nik'],
                $item['nama'],
                $item['jabatan'],
                round($item['overtime'], 2),
                $item['gaji'],
                round($item['gaji'] * $item['overtime'] / 173),
            ]));
        }

        $writer->close();

        return $path;
    }
}
