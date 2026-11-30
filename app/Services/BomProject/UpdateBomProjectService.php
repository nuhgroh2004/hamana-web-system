<?php

namespace App\Services\BomProject;

use App\Models\BomProject;

class UpdateBomProjectService
{
    /**
     * Update a BOM project.
     */
    public function handle(BomProject $project, array $data): BomProject
    {
        $deskripsi = trim((string) ($data['deskripsi'] ?? ''));

        $project->nama = trim((string) $data['nama']);
        $project->deskripsi = $deskripsi === '' ? null : $deskripsi;
        $project->save();

        return $project;
    }
}
