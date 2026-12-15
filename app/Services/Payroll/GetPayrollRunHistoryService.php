<?php

namespace App\Services\Payroll;

use App\Models\PayrollRun;

class GetPayrollRunHistoryService
{
    /**
     * @return list<array<string, mixed>>
     */
    public function handle(): array
    {
        return PayrollRun::query()
            ->with('generator:id,name')
            ->where('status', 'generated')
            ->orderByDesc('tahun')
            ->orderByDesc('bulan')
            ->get()
            ->map(fn (PayrollRun $run) => [
                'id' => $run->id,
                'user' => $run->generator?->name ?? 'Tidak diketahui',
                'dari' => $run->tanggal_awal->format('Y-m-d'),
                'sampai' => $run->tanggal_akhir->format('Y-m-d'),
                'at' => $run->saved_at?->toIso8601String(),
                'bulan' => (int) $run->bulan,
                'tahun' => (int) $run->tahun,
            ])
            ->all();
    }
}
