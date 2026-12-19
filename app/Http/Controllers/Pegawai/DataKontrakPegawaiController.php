<?php

namespace App\Http\Controllers\Pegawai;

use App\Http\Controllers\Controller;
use App\Services\Pegawai\GetDaftarKontrakPegawaiService;
use Illuminate\Contracts\View\View;

class DataKontrakPegawaiController extends Controller
{
    public function index(GetDaftarKontrakPegawaiService $getDaftarKontrak): View
    {
        return view('hris.plain-page', [
            'title' => 'Data Kontrak Pegawai',
            'active' => 'data-pegawai',
            'content' => 'hris.data-pegawai.kontrak',
            'initialData' => $getDaftarKontrak->handle(),
        ]);
    }
}
