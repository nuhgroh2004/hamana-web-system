<?php

namespace App\Services\Project;

use App\Models\Project;
use App\Models\ProjectType;

class GetProjectTypesService
{
    /**
     * Return every type of the given project.
     */
    public function handle(Project $project): array
    {
        return $project->types()
            ->orderBy('nama')
            ->get()
            ->map(fn (ProjectType $type) => [
                'id' => $type->id,
                'nama' => $type->nama,
            ])
            ->all();
    }
}
