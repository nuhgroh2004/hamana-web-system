<?php

namespace App\Http\Controllers\Produksi;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

class DashboardProduksiController extends Controller
{
    public function produksi(): View
    {
        return view('dashboard-produksi.produksi');
    }

    public function safety(): View
    {
        return view('dashboard-produksi.safety');
    }

    public function quality(): View
    {
        return view('dashboard-produksi.quality');
    }

    public function delivery(): View
    {
        return view('dashboard-produksi.delivery');
    }
}
