<?php

namespace App\Services\Payroll;

use App\Models\PayrollRun;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DeletePayrollRunService
{
    public function handle(int $runId): void
    {
        DB::transaction(function () use ($runId) {
            $run = PayrollRun::query()->lockForUpdate()->findOrFail($runId);
            if ($run->status !== 'generated') {
                throw ValidationException::withMessages([
                    'payroll' => 'Hanya payroll tersimpan yang dapat dihapus.',
                ]);
            }

            $run->delete();
        });
    }
}
