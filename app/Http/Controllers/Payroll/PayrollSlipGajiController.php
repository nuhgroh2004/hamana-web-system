<?php

namespace App\Http\Controllers\Payroll;

use App\Http\Controllers\Controller;
use App\Models\PayrollRunItem;
use App\Services\Payroll\GetPayrollSlipListService;
use App\Services\Payroll\GetPayrollSlipService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class PayrollSlipGajiController extends Controller
{
    public function index(Request $request, GetPayrollSlipListService $getSlips)
    {
        $filters = $request->validate([
            'bulan' => ['nullable', 'integer', 'between:1,12'],
            'tahun' => ['nullable', 'integer', 'between:2000,2100'],
        ]);
        $initialData = $getSlips->handle(
            isset($filters['bulan']) ? (int) $filters['bulan'] : null,
            isset($filters['tahun']) ? (int) $filters['tahun'] : null,
        );

        return view('hris.plain-page', [
            'title' => 'Slip Gaji',
            'active' => 'payroll-slip-gaji',
            'content' => 'payroll.slip-gaji-payroll.index',
            'initialData' => $initialData,
        ]);
    }

    public function pdf(Request $request, PayrollRunItem $payrollRunItem, GetPayrollSlipService $getSlip)
    {
        $data = $getSlip->handle($request->user(), $payrollRunItem);
        $filename = 'slip-gaji-'.$data['item']->nik.'-'.$data['run']->bulan.'-'.$data['run']->tahun.'.pdf';
        $pdf = Pdf::loadView('payroll.slip-gaji-payroll.pdf', $data)
            ->setPaper([0, 0, 595.28, 935.43], 'portrait');

        return $request->boolean('download') ? $pdf->download($filename) : $pdf->stream($filename);
    }
}
