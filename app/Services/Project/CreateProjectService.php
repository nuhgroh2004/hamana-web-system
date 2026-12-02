<?php

namespace App\Services\Project;

use App\Models\Project;

class CreateProjectService
{
    /**
     * Create a BOM project.
     */
    public function handle(array $data): Project
    {
        $deskripsi = trim((string) ($data['deskripsi'] ?? ''));

        return Project::query()->create([
            'nama' => trim((string) $data['nama']),
            'deskripsi' => $deskripsi === '' ? null : $deskripsi,
        ]);
    }
}
