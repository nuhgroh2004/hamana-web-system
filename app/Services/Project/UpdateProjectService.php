<?php

namespace App\Services\Project;

use App\Models\Project;

class UpdateProjectService
{
    /**
     * Update a BOM project.
     */
    public function handle(Project $project, array $data): Project
    {
        $deskripsi = trim((string) ($data['deskripsi'] ?? ''));

        $project->nama = trim((string) $data['nama']);
        $project->deskripsi = $deskripsi === '' ? null : $deskripsi;
        $project->save();

        return $project;
    }
}
