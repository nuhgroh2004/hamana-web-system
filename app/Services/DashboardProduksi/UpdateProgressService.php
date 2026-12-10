<?php

namespace App\Services\DashboardProduksi;

use App\Models\ProductionProject;

class UpdateProgressService
{
    /**
     * Simpan persen satu tahap proses (8 tahap, lihat STEPS di data.js).
     */
    public function handle(ProductionProject $project, int $step, int $percent): ProductionProject
    {
        $progress = $project->progress ?? array_fill(0, 8, 0);
        $progress[$step] = $percent;

        $progressAt = $project->progress_at ?? array_fill(0, 8, null);
        $progressAt[$step] = now()->toIso8601String();

        $project->update(['progress' => $progress, 'progress_at' => $progressAt]);

        return $project;
    }
}
