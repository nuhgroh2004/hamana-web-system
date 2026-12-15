<?php

namespace App\Services\Payroll;

use App\Models\PayrollRun;
use App\Models\PayrollRunItem;

class GetPayrollSlipListService
{
    /**
     * @return array{periods: list<array{bulan: int, tahun: int}>, selected: array{bulan: int, tahun: int}|null, data: list<array<string, mixed>>}
     */
    public function handle(?int $bulan = null, ?int $tahun = null): array
    {
        $periods = PayrollRun::query()
            ->where('status', 'generated')
            ->orderByDesc('tahun')
            ->orderByDesc('bulan')
            ->get(['bulan', 'tahun'])
            ->map(fn (PayrollRun $run) => ['bulan' => (int) $run->bulan, 'tahun' => (int) $run->tahun])
            ->all();

        if ($periods === []) {
            return ['periods' => [], 'selected' => null, 'data' => []];
        }

        $selected = collect($periods)->first(
            fn (array $period) => $period['bulan'] === $bulan && $period['tahun'] === $tahun
        );
        if (! $selected && $bulan !== null && $tahun !== null) {
            return ['periods' => $periods, 'selected' => ['bulan' => $bulan, 'tahun' => $tahun], 'data' => []];
        }
        $selected ??= $periods[0];
        $items = PayrollRunItem::query()
            ->with('run:id,bulan,tahun,status')
            ->whereHas('run', fn ($query) => $query->where('status', 'generated')
                ->where('bulan', $selected['bulan'])
                ->where('tahun', $selected['tahun']))
            ->orderBy('employee_name')
            ->get();

        return [
            'periods' => $periods,
            'selected' => $selected,
            'data' => $items->map(fn (PayrollRunItem $item) => [
                'id' => $item->id,
                'nik' => $item->nik,
                'nama' => $item->employee_name,
                'jabatan' => trim(($item->tingkat ?? '').' / '.($item->jabatan ?? ''), ' /'),
                'bulan' => (int) $item->run->bulan,
                'tahun' => (int) $item->run->tahun,
                'pokok' => (float) $item->basic_salary,
                'tetap' => (float) $item->fixed_allowances,
                'variabel' => (float) $item->variable_allowances,
                'lain' => (float) $item->other_allowances,
                'manfaat' => (float) $item->benefits,
                'potongan' => (float) $item->total_deduction,
                'total' => (float) $item->gross_salary,
                'bersih' => (float) $item->net_salary,
                'pdf' => route('api.payroll-slip-gaji.pdf', $item),
                'download' => route('api.payroll-slip-gaji.pdf', ['payrollRunItem' => $item, 'download' => 1]),
            ])->all(),
        ];
    }
}
