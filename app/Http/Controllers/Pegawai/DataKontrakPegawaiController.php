<?php

namespace App\Http\Controllers\Pegawai;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

class DataKontrakPegawaiController extends Controller
{
    public function index(): View
    {
        return view('hris.plain-page', [
            'title' => 'Data Kontrak Pegawai',
            'active' => 'data-pegawai',
            'content' => 'hris.data-pegawai.kontrak',
        ]);
    }
}
