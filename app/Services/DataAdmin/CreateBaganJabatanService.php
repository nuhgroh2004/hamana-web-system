<?php

namespace App\Services\DataAdmin;

use App\Models\BaganJabatan;

class CreateBaganJabatanService
{
    /**
     * Create a new position under the given parent.
     */
    public function handle(array $data): BaganJabatan
    {
        $parentId = (int) $data['parent_id'];

        return BaganJabatan::query()->create([
            'parent_id' => $parentId,
            'nama' => trim((string) $data['nama']),
            'urutan' => (int) BaganJabatan::query()->where('parent_id', $parentId)->max('urutan') + 1,
        ]);
    }
}
