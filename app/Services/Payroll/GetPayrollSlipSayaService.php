<?php

namespace App\Services\Payroll;

use App\Models\Employee;
use App\Models\PayrollRunItem;
use App\Models\User;

class GetPayrollSlipSayaService
{
    /**
     * @return list<array{id: int, bulan: int, tahun: int, url: string}>
     */
    public function handle(User $user): array
    {
        $employee = $this->employee($user);

        if (! $employee) {
            return [];
        }

        return PayrollRunItem::query()
            ->join('payroll_runs', 'payroll_runs.id', '=', 'payroll_run_items.payroll_run_id')
            ->where('payroll_run_items.employee_id', $employee->id)
            ->where('payroll_runs.status', 'generated')
            ->orderByDesc('payroll_runs.tahun')
            ->orderByDesc('payroll_runs.bulan')
            ->select('payroll_run_items.*')
            ->with('run:id,bulan,tahun,status')
            ->get()
            ->map(fn (PayrollRunItem $item) => [
                'id' => $item->id,
                'bulan' => (int) $item->run->bulan,
                'tahun' => (int) $item->run->tahun,
                'url' => route('api.payroll-slip-gaji.pdf', $item),
            ])
            ->all();
    }

    private function employee(User $user): ?Employee
    {
        $employee = Employee::query()->where('user_id', $user->id)->first();

        if (! $employee && $user->nik) {
            $employee = Employee::query()
                ->where('nik', $user->nik)
                ->whereNull('user_id')
                ->first();
        }

        return $employee;
    }
}
