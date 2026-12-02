<?php

namespace App\Services\Project;

use App\Models\ProjectCustomer;

class UpdateProjectCustomerService
{
    /**
     * Update a type customer.
     */
    public function handle(ProjectCustomer $customer, array $data): ProjectCustomer
    {
        $deskripsi = trim((string) ($data['deskripsi'] ?? ''));

        $customer->nama = trim((string) $data['nama']);
        $customer->deskripsi = $deskripsi === '' ? null : $deskripsi;
        $customer->save();

        return $customer;
    }
}
