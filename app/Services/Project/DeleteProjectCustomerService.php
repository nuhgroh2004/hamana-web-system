<?php

namespace App\Services\Project;

use App\Models\ProjectCustomer;

class DeleteProjectCustomerService
{
    /**
     * Delete a type customer.
     */
    public function handle(ProjectCustomer $customer): void
    {
        $customer->delete();
    }
}
