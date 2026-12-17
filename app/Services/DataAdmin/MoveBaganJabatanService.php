<?php

namespace App\Services\DataAdmin;

use App\Models\BaganJabatan;
use Illuminate\Validation\ValidationException;

class MoveBaganJabatanService
{
    /**
     * Move a position under another position.
     */
    public function handle(BaganJabatan $jabatan, int $parentId): BaganJabatan
    {
        if ($jabatan->parent_id === null) {
            throw ValidationException::withMessages([
                'parent_id' => 'Jabatan utama tidak dapat dipindahkan.',
            ]);
        }

        $target = BaganJabatan::query()->find($parentId);

        if (! $target) {
            throw ValidationException::withMessages([
                'parent_id' => 'Jabatan tujuan tidak ditemukan.',
            ]);
        }

        if ($target->id === $jabatan->id || in_array($target->id, $this->descendantIds($jabatan), true)) {
            throw ValidationException::withMessages([
                'parent_id' => 'Jabatan tidak dapat dipindahkan ke bawahannya sendiri.',
            ]);
        }

        $jabatan->parent_id = $target->id;
        $jabatan->urutan = (int) BaganJabatan::query()->where('parent_id', $target->id)->max('urutan') + 1;
        $jabatan->save();

        return $jabatan;
    }

    /**
     * @return list<int>
     */
    private function descendantIds(BaganJabatan $jabatan): array
    {
        $ids = [];
        $stack = [$jabatan->id];

        while ($stack) {
            $childIds = BaganJabatan::query()
                ->where('parent_id', array_pop($stack))
                ->pluck('id')
                ->all();

            foreach ($childIds as $id) {
                $ids[] = $id;
                $stack[] = $id;
            }
        }

        return $ids;
    }
}
