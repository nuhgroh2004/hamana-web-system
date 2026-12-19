<?php

namespace App\Services\Pegawai;

use App\Models\Intern;

class DeleteMagangService
{
    public function handle(Intern $intern): void
    {
        $intern->delete();
    }
}
