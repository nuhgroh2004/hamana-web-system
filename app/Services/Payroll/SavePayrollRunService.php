<?php

namespace App\Services\Payroll;

use App\Models\PayrollRun;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SavePayrollRunService
{
    public function handle(int $runId): PayrollRun
    {
        return DB::transaction(function () use ($runId) {
            $run = PayrollRun::query()->lockForUpdate()->findOrFail($runId);
            if ($run->status !== 'draft') {
                throw ValidationException::withMessages([
                    'payroll' => 'Payroll ini sudah tersimpan dan tidak dapat disimpan ulang.',
                ]);
            }
            if (! $run->items()->exists()) {
                throw ValidationException::withMessages([
                    'payroll' => 'Tidak ada rincian payroll yang dapat disimpan.',
                ]);
            }

            $run->update(['status' => 'generated', 'saved_at' => now()]);

            return $run;
        });
    }
}
