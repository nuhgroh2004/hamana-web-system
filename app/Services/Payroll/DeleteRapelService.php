<?php

namespace App\Services\Payroll;

use App\Models\Rapel;

class DeleteRapelService
{
    public function handle(Rapel $rapel): void
    {
        $rapel->delete();
    }
}
