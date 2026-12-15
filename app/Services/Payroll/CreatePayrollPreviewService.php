<?php

namespace App\Services\Payroll;

use App\Models\PayrollRun;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreatePayrollPreviewService
{
    public function __construct(private readonly CalculatePayrollService $calculatePayroll)
    {
    }

    public function handle(string $tanggalAwal, string $tanggalAkhir, int $userId): PayrollRun
    {
        $tanggal = \Illuminate\Support\Carbon::parse($tanggalAkhir);
        $bulan = $tanggal->month;
        $tahun = $tanggal->year;
        $calculation = $this->calculatePayroll->handle($tanggalAwal, $tanggalAkhir, $bulan, $tahun);

        return DB::transaction(function () use ($tanggalAwal, $tanggalAkhir, $userId, $bulan, $tahun, $calculation) {
            $run = PayrollRun::query()
                ->where('bulan', $bulan)
                ->where('tahun', $tahun)
                ->lockForUpdate()
                ->first();

            if ($run?->status === 'generated') {
                throw ValidationException::withMessages([
                    'periode' => "Payroll {$bulan}/{$tahun} sudah pernah disimpan.",
                ]);
            }

            $run ??= new PayrollRun(['bulan' => $bulan, 'tahun' => $tahun]);
            $run->fill([
                'tanggal_awal' => $tanggalAwal,
                'tanggal_akhir' => $tanggalAkhir,
                'status' => 'draft',
                'generated_by' => $userId,
                'bpjs_settings' => $calculation['settings'],
                'generated_at' => now(),
                'saved_at' => null,
            ])->save();
            $run->items()->delete();
            $run->items()->createMany($calculation['items']);

            return $run;
        });
    }
}
