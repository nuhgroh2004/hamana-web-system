<?php

namespace App\Services\Payroll;

use App\Models\Rapel;

class UpdateRapelService
{
    public function handle(Rapel $rapel, array $data): Rapel
    {
        $rapel->update($data);

        return $rapel;
    }
}
