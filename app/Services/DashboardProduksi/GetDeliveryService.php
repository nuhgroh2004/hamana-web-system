<?php

namespace App\Services\DashboardProduksi;

use App\Models\ProductionDelivery;
use Illuminate\Database\Eloquent\Collection;

class GetDeliveryService
{
    /**
     * Nearest pickup first, unscheduled rows last.
     *
     * @return Collection<int, ProductionDelivery>
     */
    public function handle(): Collection
    {
        return ProductionDelivery::query()->orderBy('pickup_date')->orderBy('pickup_time')->get();
    }
}
