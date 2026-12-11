<?php

namespace App\Services\Payroll;

use App\Models\Rapel;

class CreateRapelService
{
    public function handle(array $data): Rapel
    {
        return Rapel::create($data);
    }
}
