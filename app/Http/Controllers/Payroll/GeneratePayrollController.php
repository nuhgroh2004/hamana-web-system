<?php

namespace App\Http\Controllers\Payroll;

use App\Http\Controllers\Controller;
use App\Models\PayrollRun;
use App\Models\PayrollRunItem;
use App\Services\Payroll\CreatePayrollPreviewService;
use App\Services\Payroll\DeletePayrollRunService;
use App\Services\Payroll\GetPayrollPreviewService;
use App\Services\Payroll\GetPayrollRunHistoryService;
use App\Services\Payroll\SavePayrollRunService;
use App\Services\Payroll\UpdatePayrollRunItemsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GeneratePayrollController extends Controller
{
    public function index(GetPayrollRunHistoryService $getHistory)
    {
        return view('hris.plain-page', [
            'title' => 'Generate Payroll',
            'active' => 'generate-payroll',
            'content' => 'payroll.generate-payroll.index',
            'initialData' => ['history' => $getHistory->handle()],
        ]);
    }

    public function preview(Request $request, GetPayrollPreviewService $getPreview)
    {
        $data = $request->validate([
            'draft_id' => ['required', 'integer', 'min:1'],
            'mode' => ['nullable', 'in:view,edit'],
        ]);
        $mode = $data['mode'] ?? 'draft';

        return view('hris.plain-page', [
            'title' => $mode === 'edit' ? 'Edit Payroll' : ($mode === 'view' ? 'Lihat Payroll' : 'Preview Payroll'),
            'active' => 'generate-payroll',
            'content' => 'payroll.generate-payroll.priview',
            'initialData' => $getPreview->handle((int) $data['draft_id'], $mode),
        ]);
    }

    public function createPreview(Request $request, CreatePayrollPreviewService $createPreview): JsonResponse
    {
        $data = $request->validate([
            'dari' => ['required', 'date_format:Y-m-d'],
            'sampai' => ['required', 'date_format:Y-m-d', 'after_or_equal:dari'],
        ]);
        $run = $createPreview->handle($data['dari'], $data['sampai'], (int) $request->user()->id);

        return response()->json([
            'preview_url' => route('generate-payroll.priview', ['draft_id' => $run->id]),
        ], 201);
    }

    public function save(PayrollRun $payrollRun, SavePayrollRunService $savePayroll): JsonResponse
    {
        $savePayroll->handle($payrollRun->id);

        return response()->json(['redirect_url' => route('module', 'generate-payroll')]);
    }

    public function update(
        Request $request,
        PayrollRun $payrollRun,
        UpdatePayrollRunItemsService $updatePayroll,
    ): JsonResponse {
        $fields = array_keys(PayrollRunItem::PREVIEW_EDITABLE_FIELDS);
        $rules = [
            'items' => ['required', 'array', 'min:1'],
            'items.*' => ['required', 'array:id,'.implode(',', $fields)],
            'items.*.id' => ['required', 'integer', 'distinct'],
        ];

        foreach ($fields as $field) {
            $range = $field === 'adjustment_deduction'
                ? 'between:-9999999999999,9999999999999'
                : 'between:0,9999999999999';
            $rules["items.*.{$field}"] = ['sometimes', 'required', 'numeric', 'decimal:0,2', $range];
        }

        $data = $request->validate($rules);
        $updatePayroll->handle($payrollRun->id, $data['items']);

        return response()->json(['redirect_url' => route('module', 'generate-payroll')]);
    }

    public function destroy(PayrollRun $payrollRun, DeletePayrollRunService $deletePayroll): JsonResponse
    {
        $deletePayroll->handle($payrollRun->id);

        return response()->json(['redirect_url' => route('module', 'generate-payroll')]);
    }
}
