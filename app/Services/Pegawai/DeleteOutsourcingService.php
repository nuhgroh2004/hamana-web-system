<?php

namespace App\Services\Pegawai;

use App\Models\Outsourcing;

class DeleteOutsourcingService
{
    public function handle(Outsourcing $outsourcing): void
    {
        $outsourcing->delete();
    }
}
