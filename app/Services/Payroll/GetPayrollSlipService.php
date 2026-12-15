<?php

namespace App\Services\Payroll;

use App\Models\PayrollRunItem;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class GetPayrollSlipService
{
    /**
     * @return array{item: PayrollRunItem, run: \App\Models\PayrollRun}
     */
    public function handle(PayrollRunItem $item): array
    {
        $item->load('run');
        if ($item->run->status !== 'generated') {
            throw (new ModelNotFoundException())->setModel(PayrollRunItem::class, [$item->id]);
        }

        return ['item' => $item, 'run' => $item->run];
    }
}
