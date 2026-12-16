<?php

namespace App\Http\Controllers\Payroll;

use App\Http\Controllers\Controller;
use App\Services\Payroll\GetLaporanPayrollService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LaporanPayrollController extends Controller
{
    public function show(Request $request, string $jenis, GetLaporanPayrollService $getLaporan): JsonResponse
    {
        abort_unless($request->user()?->canAccess('laporan-'.$jenis), 403);

        $data = $request->validate([
            'bulan' => ['required', 'integer', 'between:1,12'],
            'tahun' => ['required', 'integer', 'between:2000,2100'],
        ]);

        return response()->json($getLaporan->handle(
            $jenis,
            (int) $data['bulan'],
            (int) $data['tahun'],
            $request->user()?->language ?? 'ID',
        ));
    }
}
