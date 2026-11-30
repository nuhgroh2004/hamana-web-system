<?php

namespace App\Services\BomProject;

use App\Models\BomProjectCustomer;

class UpdateBomProjectCustomerService
{
    /**
     * Update a type customer.
     */
    public function handle(BomProjectCustomer $customer, array $data): BomProjectCustomer
    {
        $deskripsi = trim((string) ($data['deskripsi'] ?? ''));

        $customer->nama = trim((string) $data['nama']);
        $customer->deskripsi = $deskripsi === '' ? null : $deskripsi;
        $customer->save();

        return $customer;
    }
}
