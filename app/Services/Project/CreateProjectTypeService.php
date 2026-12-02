<?php

namespace App\Services\Project;

use App\Models\Project;
use App\Models\ProjectType;

class CreateProjectTypeService
{
    /**
     * Create a type under the given project.
     */
    public function handle(Project $project, array $data): ProjectType
    {
        return $project->types()->create([
            'nama' => trim((string) $data['nama']),
        ]);
    }
}
