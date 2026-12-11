<?php

namespace App\Services\DashboardProduksi;

use App\Models\ProductionIncident;
use Illuminate\Database\Eloquent\Collection;

class GetIncidentService
{
    /**
     * Latest incidents first.
     *
     * @return Collection<int, ProductionIncident>
     */
    public function handle(): Collection
    {
        return ProductionIncident::query()->with('project')->latest('date')->latest('id')->get();
    }
}
