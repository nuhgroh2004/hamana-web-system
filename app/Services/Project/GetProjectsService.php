<?php

namespace App\Services\Project;

use App\Models\Project;

class GetProjectsService
{
    /**
     * Return every BOM project ordered by name.
     */
    public function handle(): array
    {
        return Project::query()
            ->orderBy('nama')
            ->get()
            ->map(fn (Project $project) => [
                'id' => $project->id,
                'nama' => $project->nama,
                'deskripsi' => $project->deskripsi,
            ])
            ->all();
    }
}
