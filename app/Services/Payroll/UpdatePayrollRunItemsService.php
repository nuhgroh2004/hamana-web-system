<?php

namespace App\Services\Payroll;

use App\Models\PayrollRun;
use App\Models\PayrollRunItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UpdatePayrollRunItemsService
{
    /**
     * @param  list<array<string, int|float|string>>  $rows
     */
    public function handle(int $runId, array $rows): void
    {
        DB::transaction(function () use ($runId, $rows) {
            $run = PayrollRun::query()->lockForUpdate()->findOrFail($runId);
            if ($run->status !== 'generated') {
                throw ValidationException::withMessages([
                    'payroll' => 'Hanya payroll tersimpan yang dapat diedit.',
                ]);
            }

            $ids = array_column($rows, 'id');
            $items = $run->items()
                ->whereIn('id', $ids)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($items->count() !== count($rows)) {
                throw ValidationException::withMessages([
                    'items' => 'Rincian payroll tidak ditemukan pada periode ini.',
                ]);
            }

            foreach ($rows as $row) {
                $item = $items->get((int) $row['id']);
                foreach (PayrollRunItem::PREVIEW_EDITABLE_FIELDS as $field => $column) {
                    if (array_key_exists($field, $row)) {
                        $item->{$column} = $this->money($row[$field]);
                    }
                }

                $this->recalculate($item);
                $item->save();
            }
        });
    }

    private function recalculate(PayrollRunItem $item): void
    {
        $fixedAllowances = $this->money(
            $item->professional_allowance
            + $item->position_allowance
            + $item->external_allowance
            + $item->adjustment_proporsional
        );
        $fixedSalary = $this->money($item->basic_salary + $fixedAllowances);
        $variableAllowances = $this->money(
            $item->transport
            + $item->performance
            + $item->lunch
            + $item->overtime
            + $item->add_job
        );
        $otherAllowances = $this->money(
            $item->rapel
            + $item->thr
            + $item->bonus
            + $item->project
            + $item->kompensasi
            + $item->others
        );
        $benefits = $this->money($item->jkk + $item->jkm + $item->jht + $item->jp + $item->reguler);
        $gross = $this->money($fixedSalary + $variableAllowances + $otherAllowances + $benefits);
        $deductionsBpjsTk = $this->money(
            $item->deduction_jkk_c
            + $item->deduction_jkm_c
            + $item->deduction_jht_c
            + $item->deduction_jht_e
            + $item->deduction_jp_c
            + $item->deduction_jp_e
        );
        $deductionsBpjsKesehatan = $this->money(
            $item->deduction_reguler_c
            + $item->deduction_reguler_e
            + $item->dependent_1
            + $item->dependent_2
            + $item->dependent_3
        );
        $deductionsOther = $this->money(
            $item->overholiday
            + $item->pinjaman
            + $item->simpanan_koperasi
            + $item->adjustment_deduction
            + $item->pot_lain
        );
        $totalDeduction = $this->money($deductionsBpjsTk + $deductionsBpjsKesehatan + $deductionsOther);

        $item->fill([
            'fixed_allowances' => $fixedAllowances,
            'fixed_salary' => $fixedSalary,
            'variable_allowances' => $variableAllowances,
            'other_allowances' => $otherAllowances,
            'benefits' => $benefits,
            'gross_salary' => $gross,
            'deductions_bpjs_tk' => $deductionsBpjsTk,
            'deductions_bpjs_kesehatan' => $deductionsBpjsKesehatan,
            'deductions_other' => $deductionsOther,
            'total_deduction' => $totalDeduction,
            'net_salary' => $this->money($gross - $totalDeduction),
        ]);
    }

    private function money(mixed $value): float
    {
        return round((float) ($value ?? 0), 2);
    }
}
