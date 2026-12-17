<?php

namespace App\Services\DataAdmin;

use App\Models\BaganJabatan;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DeleteBaganJabatanService
{
    /**
     * Delete a position and promote its direct children to its parent.
     */
    public function handle(BaganJabatan $jabatan): void
    {
        if ($jabatan->parent_id === null) {
            throw ValidationException::withMessages([
                'jabatan' => 'Jabatan utama tidak dapat dihapus.',
            ]);
        }

        DB::transaction(function () use ($jabatan) {
            $parentId = $jabatan->parent_id;
            $siblings = BaganJabatan::query()
                ->where('parent_id', $parentId)
                ->orderBy('urutan')
                ->orderBy('id')
                ->get();
            $children = $jabatan->children()->get();
            $ordered = [];

            foreach ($siblings as $sibling) {
                if ($sibling->id === $jabatan->id) {
                    foreach ($children as $child) {
                        $ordered[] = $child;
                    }
                } else {
                    $ordered[] = $sibling;
                }
            }

            foreach ($ordered as $index => $node) {
                $node->parent_id = $parentId;
                $node->urutan = $index;
                $node->save();
            }

            $jabatan->delete();
        });
    }
}
