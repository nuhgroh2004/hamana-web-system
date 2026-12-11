<?php

namespace App\Services\DashboardProduksi;

use App\Models\ProductionProject;
use Illuminate\Database\Eloquent\Collection;

class GetProjectService
{
    /**
     * Latest production projects first.
     *
     * @return Collection<int, ProductionProject>
     */
    public function handle(): Collection
    {
        return ProductionProject::query()->with('incidents')->latest('id')->get();
    }
}
