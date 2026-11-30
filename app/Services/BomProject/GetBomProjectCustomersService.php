<?php

namespace App\Services\BomProject;

use App\Models\BomProjectCustomer;
use App\Models\BomProjectType;

class GetBomProjectCustomersService
{
    /**
     * Return every customer of the given type.
     */
    public function handle(BomProjectType $type): array
    {
        return $type->customers()
            ->orderBy('nama')
            ->get()
            ->map(fn (BomProjectCustomer $customer) => [
                'id' => $customer->id,
                'nama' => $customer->nama,
                'deskripsi' => $customer->deskripsi,
                'created_at' => $customer->created_at?->toIso8601String(),
                'updated_at' => $customer->updated_at?->toIso8601String(),
            ])
            ->all();
    }
}
