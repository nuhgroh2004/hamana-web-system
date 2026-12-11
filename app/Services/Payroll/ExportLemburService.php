<?php

namespace App\Services\Payroll;

use App\Models\Lembur;
use Carbon\Carbon;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Border;
use OpenSpout\Common\Entity\Style\BorderPart;
use OpenSpout\Common\Entity\Style\CellAlignment;
use OpenSpout\Common\Entity\Style\CellVerticalAlignment;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Options;
use OpenSpout\Writer\XLSX\Writer;

class ExportLemburService
{
    private const KOLOM = 8;

    /**
     * Detail upah lembur per baris, ditotal per karyawan.
     * Upah sejam = gaji total / 173, upah lembur = gaji total x overtime / 173.
     */
    public function handle(?string $dari = null, ?string $sampai = null): string
    {
        $path = tempnam(sys_get_temp_dir(), 'lembur-');
        abort_if($path === false, 500);
        @unlink($path);
        $path .= '.xlsx';

        $rows = Lembur::query()
            ->with('employee:id,nik,nama,jabatan', 'employee.payroll')
            ->when($dari, fn ($query) => $query->whereDate('tanggal', '>=', $dari))
            ->when($sampai, fn ($query) => $query->whereDate('tanggal', '<=', $sampai))
            ->orderBy('tanggal')
            ->get()
            ->filter(fn (Lembur $row) => $row->employee !== null)
            ->sortBy(fn (Lembur $row) => $row->employee->nama);

        $options = new Options;
        $options->DEFAULT_ROW_HEIGHT = 18;

        foreach ([6, 42, 12, 11, 9, 9, 16, 18] as $index => $width) {
            $options->setColumnWidth($width, $index + 1);
        }

        $garis = new Border(
            new BorderPart(Border::LEFT, width: Border::WIDTH_THIN),
            new BorderPart(Border::RIGHT, width: Border::WIDTH_THIN),
            new BorderPart(Border::TOP, width: Border::WIDTH_THIN),
            new BorderPart(Border::BOTTOM, width: Border::WIDTH_THIN),
        );

        $gaya = function (string $align = CellAlignment::LEFT, bool $bold = false, ?string $format = null) use ($garis): Style {
            $style = (new Style)
                ->setBorder($garis)
                ->setFontSize(10)
                ->setCellAlignment($align)
                ->setCellVerticalAlignment(CellVerticalAlignment::CENTER);

            if ($bold) {
                $style->setFontBold();
            }

            if ($format !== null) {
                $style->setFormat($format);
            }

            return $style;
        };

        $uang = '"Rp"#,##0.00';
        $uangBulat = '"Rp"#,##0';

        $header = ['No.', 'Detail Karyawan', 'Tanggal', 'Tipe', 'Mulai', 'Selesai', 'Upah Rp', 'Overtime Rp'];
        $headerStyles = array_fill(0, self::KOLOM, $gaya(CellAlignment::CENTER, true));

        $dataStyles = [
            $gaya(CellAlignment::CENTER),
            $gaya(),
            $gaya(CellAlignment::CENTER),
            $gaya(CellAlignment::CENTER),
            $gaya(CellAlignment::CENTER),
            $gaya(CellAlignment::CENTER),
            $gaya(CellAlignment::RIGHT, format: $uang),
            $gaya(CellAlignment::RIGHT, format: $uang),
        ];

        $judulStyle = $gaya(CellAlignment::CENTER, true);
        $judulStyle->setFontSize(12);
        $periodeStyle = $gaya();
        $totalStyle = $gaya(CellAlignment::CENTER, true);
        $totalUangStyle = $gaya(CellAlignment::RIGHT, true, $uangBulat);
        $totalStyles = [...array_fill(0, self::KOLOM - 1, $totalStyle), $totalUangStyle];

        $awal = $dari ? Carbon::parse($dari) : $rows->min('tanggal');
        $akhir = $sampai ? Carbon::parse($sampai) : $rows->max('tanggal');

        $writer = new Writer($options);
        $writer->openToFile($path);

        $writer->addRow(Row::fromValues(['DETAIL UPAH LEMBUR KARYAWAN', ...array_fill(1, self::KOLOM - 1, '')], $judulStyle));
        $writer->addRow(Row::fromValues([
            'Periode: '.($awal?->format('d/m/Y') ?: '-').' - '.($akhir?->format('d/m/Y') ?: '-'),
            ...array_fill(1, self::KOLOM - 1, ''),
        ], $periodeStyle));
        $writer->addRow(Row::fromValues([]));

        $options->mergeCells(0, 1, self::KOLOM - 1, 1);
        $options->mergeCells(0, 2, self::KOLOM - 1, 2);

        $writer->addRow(Row::fromValuesWithStyles($header, null, $headerStyles));

        $nomor = 0;
        $baris = 4;
        $total = 0;

        foreach ($rows->groupBy(fn (Lembur $row) => $row->employee_id) as $grup) {
            $employee = $grup->first()->employee;
            $payroll = $employee->payroll;
            $gaji = $payroll
                ? (float) $payroll->gaji_pokok
                    + (float) $payroll->tunjangan_profesional
                    + (float) $payroll->tunjangan_jabatan
                    + (float) $payroll->add_job
                : 0;
            $upah = $gaji / 173;
            $subtotal = 0.0;

            foreach ($grup as $row) {
                $nomor++;
                $baris++;
                $overtime = $gaji * (float) $row->overtime_total / 173;
                $subtotal += $overtime;

                $writer->addRow(Row::fromValuesWithStyles([
                    $nomor,
                    $employee->nik.' - '.$employee->nama,
                    $row->tanggal->format('d/m/Y'),
                    $row->tipe === 'H' ? 'Holiday' : 'Work Day',
                    substr((string) $row->jam_masuk, 0, 5),
                    substr((string) $row->jam_keluar, 0, 5),
                    $upah,
                    $overtime,
                ], null, $dataStyles));
            }

            $baris++;
            $writer->addRow(Row::fromValuesWithStyles([
                'Total Overtime - '.$employee->nik.' '.$employee->nama,
                ...array_fill(1, self::KOLOM - 2, ''),
                round($subtotal),
            ], null, $totalStyles));
            $options->mergeCells(0, $baris, self::KOLOM - 2, $baris);

            $total += round($subtotal);
        }

        $baris++;
        $writer->addRow(Row::fromValuesWithStyles([
            'TOTAL OVERTIME SELURUH KARYAWAN',
            ...array_fill(1, self::KOLOM - 2, ''),
            $total,
        ], null, $totalStyles));
        $options->mergeCells(0, $baris, self::KOLOM - 2, $baris);

        $writer->close();

        return $path;
    }
}
