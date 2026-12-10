<?php

namespace App\Http\Controllers\Payroll;

use App\Http\Controllers\Controller;
use App\Services\Payroll\EnsurePayrollPegawaiService;
use App\Services\Payroll\GetDaftarPayrollPegawaiService;
use Illuminate\Http\JsonResponse;

class MasterDataPegawaiController extends Controller
{
    public function index(
        EnsurePayrollPegawaiService $ensurePayroll,
        GetDaftarPayrollPegawaiService $getDaftarPayroll,
    ): JsonResponse {
        $ensurePayroll->handle();

        return response()->json($getDaftarPayroll->handle());
    }
}
