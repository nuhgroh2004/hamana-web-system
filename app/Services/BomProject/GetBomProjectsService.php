<?php

namespace App\Services\BomProject;

use App\Models\BomProject;

class GetBomProjectsService
{
    /**
     * Return every BOM project ordered by name.
     */
    public function handle(): array
    {
        return BomProject::query()
            ->orderBy('nama')
            ->get()
            ->map(fn (BomProject $project) => [
                'id' => $project->id,
                'nama' => $project->nama,
                'deskripsi' => $project->deskripsi,
            ])
            ->all();
    }
}
