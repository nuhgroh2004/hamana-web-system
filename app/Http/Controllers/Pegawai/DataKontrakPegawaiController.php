<?php

namespace App\Http\Controllers\Pegawai;

use App\Http\Controllers\Controller;
use App\Services\DataAdmin\GetDepartementService;
use App\Services\DataAdmin\GetDivisiService;
use App\Services\Pegawai\ExportKontrakPegawaiService;
use App\Services\Pegawai\GetDaftarKontrakPegawaiService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DataKontrakPegawaiController extends Controller
{
    public function index(GetDaftarKontrakPegawaiService $getDaftarKontrak): View
    {
        $departementList = app(GetDepartementService::class)->handle([])['data'];
        $divisiMap = [];

        foreach ($departementList as $departement) {
            $divisiMap[$departement['nama']] = array_column(
                app(GetDivisiService::class)->handle(['departement_id' => $departement['id']])['data'],
                'nama',
            );
        }

        return view('hris.plain-page', [
            'title' => 'Data Kontrak Pegawai',
            'active' => 'data-pegawai',
            'content' => 'hris.data-pegawai.kontrak',
            'initialData' => $getDaftarKontrak->handle(),
            'departemenList' => array_column($departementList, 'nama'),
            'divisiMap' => $divisiMap,
        ]);
    }

    public function export(Request $request, ExportKontrakPegawaiService $exportKontrak): BinaryFileResponse
    {
        $validated = $request->validate([
            'tab' => ['required', 'in:tetap,kontrak,outsourcing,magang'],
            'search' => ['nullable', 'string', 'max:200'],
        ]);

        $tab = $validated['tab'];
        $path = $exportKontrak->handle($tab, $validated['search'] ?? null);

        return response()
            ->download($path, 'data-'.$tab.'-'.now()->format('Ymd-His').'.xlsx', [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])
            ->deleteFileAfterSend(true);
    }
}
