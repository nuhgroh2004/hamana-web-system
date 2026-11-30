<?php

namespace App\Services\BomProject;

use App\Models\BomProject;

class CreateBomProjectService
{
    /**
     * Create a BOM project.
     */
    public function handle(array $data): BomProject
    {
        $deskripsi = trim((string) ($data['deskripsi'] ?? ''));

        return BomProject::query()->create([
            'nama' => trim((string) $data['nama']),
            'deskripsi' => $deskripsi === '' ? null : $deskripsi,
        ]);
    }
}
