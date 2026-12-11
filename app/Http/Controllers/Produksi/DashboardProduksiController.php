<?php

namespace App\Http\Controllers\Produksi;

use App\Http\Controllers\Controller;
use App\Services\DashboardProduksi\GetProjectService;
use Illuminate\Contracts\View\View;

class DashboardProduksiController extends Controller
{
    public function produksi(GetProjectService $getProject): View
    {
        return view('dashboard-produksi.produksi', [
            'projects' => $getProject->handle(),
        ]);
    }

    public function safety(GetProjectService $getProject): View
    {
        return view('dashboard-produksi.safety', [
            'projects' => $getProject->handle(),
        ]);
    }

    public function quality(GetProjectService $getProject): View
    {
        return view('dashboard-produksi.quality', [
            'projects' => $getProject->handle(),
        ]);
    }

    public function delivery(): View
    {
        return view('dashboard-produksi.delivery');
    }
}
