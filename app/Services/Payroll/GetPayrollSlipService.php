<?php

namespace App\Services\Payroll;

use App\Models\Employee;
use App\Models\PayrollRun;
use App\Models\PayrollRunItem;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class GetPayrollSlipService
{
    /**
     * @return array{item: PayrollRunItem, run: PayrollRun}
     */
    public function handle(User $user, PayrollRunItem $item): array
    {
        abort_unless($user->canAccess('payroll-slip-gaji') || $user->canAccess('slip-gaji'), 403);

        $item->load('run');
        if ($item->run->status !== 'generated') {
            throw (new ModelNotFoundException)->setModel(PayrollRunItem::class, [$item->id]);
        }

        if (! $user->isAdmin()) {
            $employee = $this->employee($user);
            if (! $employee || $item->employee_id !== $employee->id) {
                throw (new ModelNotFoundException)->setModel(PayrollRunItem::class, [$item->id]);
            }
        }

        return ['item' => $item, 'run' => $item->run];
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
