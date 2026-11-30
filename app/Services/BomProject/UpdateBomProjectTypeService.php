<?php

namespace App\Services\BomProject;

use App\Models\BomProjectType;

class UpdateBomProjectTypeService
{
    /**
     * Update a project type.
     */
    public function handle(BomProjectType $type, array $data): BomProjectType
    {
        $type->nama = trim((string) $data['nama']);
        $type->save();

        return $type;
    }
}
