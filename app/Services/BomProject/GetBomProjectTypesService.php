<?php

namespace App\Services\BomProject;

use App\Models\BomProject;
use App\Models\BomProjectType;

class GetBomProjectTypesService
{
    /**
     * Return every type of the given project.
     */
    public function handle(BomProject $project): array
    {
        return $project->types()
            ->orderBy('nama')
            ->get()
            ->map(fn (BomProjectType $type) => [
                'id' => $type->id,
                'nama' => $type->nama,
            ])
            ->all();
    }
}
