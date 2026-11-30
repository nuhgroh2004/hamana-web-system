<?php

namespace App\Services\BomProject;

use App\Models\BomProjectCustomer;

class DeleteBomProjectCustomerService
{
    /**
     * Delete a type customer.
     */
    public function handle(BomProjectCustomer $customer): void
    {
        $customer->delete();
    }
}
