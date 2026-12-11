<?php

namespace App\Services\DashboardProduksi;

use App\Models\ProductionDelivery;

class DeleteDeliveryService
{
    public function handle(ProductionDelivery $delivery): void
    {
        $delivery->delete();
    }
}
