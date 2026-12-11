<?php

namespace App\Http\Controllers\Produksi;

use App\Http\Controllers\Controller;
use App\Services\DashboardProduksi\GetDeliveryService;
use App\Services\DashboardProduksi\GetIncidentService;
use App\Services\DashboardProduksi\GetProjectService;
use Illuminate\Contracts\View\View;

class DashboardProduksiController extends Controller
{
    public function produksi(GetProjectService $getProject, GetDeliveryService $getDelivery, GetIncidentService $getIncident): View
    {
        return view('dashboard-produksi.produksi', [
            'projects' => $getProject->handle(),
            'deliveries' => $getDelivery->handle(),
            'incidents' => $getIncident->handle(),
        ]);
    }

    public function safety(GetProjectService $getProject, GetIncidentService $getIncident): View
    {
        return view('dashboard-produksi.safety', [
            'projects' => $getProject->handle(),
            'incidents' => $getIncident->handle(),
        ]);
    }

    public function quality(GetProjectService $getProject, GetDeliveryService $getDelivery, GetIncidentService $getIncident): View
    {
        return view('dashboard-produksi.quality', [
            'projects' => $getProject->handle(),
            'deliveries' => $getDelivery->handle(),
            'incidents' => $getIncident->handle(),
        ]);
    }

    public function delivery(GetProjectService $getProject, GetDeliveryService $getDelivery, GetIncidentService $getIncident): View
    {
        return view('dashboard-produksi.delivery', [
            'projects' => $getProject->handle(),
            'deliveries' => $getDelivery->handle(),
            'incidents' => $getIncident->handle(),
        ]);
    }
}
