<?php

namespace App\Services\Payroll;

use App\Models\PayrollRun;
use App\Models\PayrollRunItem;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class GetPayrollPreviewService
{
    /**
     * @return array{run: array<string, mixed>, data: list<array<string, mixed>>}
     */
    public function handle(int $runId, string $mode = 'draft'): array
    {
        $run = PayrollRun::query()
            ->with(['items' => fn ($query) => $query->orderBy('employee_name')])
            ->where('status', $mode === 'draft' ? 'draft' : 'generated')
            ->find($runId);

        if (! $run) {
            throw (new ModelNotFoundException)->setModel(PayrollRun::class, [$runId]);
        }

        $data = $run->items->values()->map(function ($item, $index) {
            $row = [
                'id' => $item->id,
                'row_type' => 'employee',
                'no' => $index + 1,
                'nama' => $item->employee_name,
                'nik' => $item->nik,
            ];
            foreach (PayrollRunItem::PREVIEW_EDITABLE_FIELDS as $field => $column) {
                $row[$field] = (float) $item->{$column};
            }

            return $row;
        })->all();

        return [
            'run' => [
                'id' => $run->id,
                'bulan' => (int) $run->bulan,
                'tahun' => (int) $run->tahun,
                'tanggal_awal' => $run->tanggal_awal->format('Y-m-d'),
                'tanggal_akhir' => $run->tanggal_akhir->format('Y-m-d'),
            ],
            'mode' => $mode,
            'data' => $data,
        ];
    }
}
