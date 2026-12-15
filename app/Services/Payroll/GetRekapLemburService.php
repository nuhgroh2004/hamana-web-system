<?php

namespace App\Services\Payroll;

use App\Models\Lembur;

class GetRekapLemburService
{
    /**
     * Rekap upah lembur per karyawan untuk satu periode, rumusnya sama dengan
     * ExportLemburService supaya angka di layar dan berkas Excel identik.
     *
     * @return array{dari: string, sampai: string, grup: list<array<string, mixed>>, total: int}
     */
    public function handle(string $dari, string $sampai): array
    {
        $rows = Lembur::query()
            ->with('employee:id,nik,nama', 'employee.payroll')
            ->whereDate('tanggal', '>=', $dari)
            ->whereDate('tanggal', '<=', $sampai)
            ->orderBy('tanggal')
            ->get()
            ->filter(fn (Lembur $row) => $row->employee !== null)
            ->sortBy(fn (Lembur $row) => $row->employee->nama);

        $grup = [];

        foreach ($rows->groupBy(fn (Lembur $row) => $row->employee_id) as $items) {
            $employee = $items->first()->employee;
            $payroll = $employee->payroll;
            $gaji = $payroll
                ? (float) $payroll->gaji_pokok
                    + (float) $payroll->tunjangan_profesional
                    + (float) $payroll->tunjangan_jabatan
                    + (float) $payroll->add_job
                : 0;
            $upah = $gaji / 173;
            $subtotal = 0.0;
            $detail = [];

            foreach ($items as $row) {
                $overtime = $gaji * (float) $row->overtime_total / 173;
                $subtotal += $overtime;

                $detail[] = [
                    'tanggal' => $row->tanggal->format('d/m/Y'),
                    'tipe' => $row->tipe === 'H' ? 'Holiday' : 'Work Day',
                    'mulai' => substr((string) $row->jam_masuk, 0, 5),
                    'selesai' => substr((string) $row->jam_keluar, 0, 5),
                    'upah' => $upah,
                    'overtime' => $overtime,
                ];
            }

            $grup[] = [
                'nik' => $employee->nik,
                'nama' => $employee->nama,
                'detail' => $employee->nik.' - '.$employee->nama,
                'rows' => $detail,
                'subtotal' => round($subtotal),
            ];
        }

        return [
            'dari' => $dari,
            'sampai' => $sampai,
            'grup' => $grup,
            'total' => array_sum(array_column($grup, 'subtotal')),
        ];
    }
}
