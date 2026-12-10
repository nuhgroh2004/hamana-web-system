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

        $project->update(['progress' => $progress]);

        return $project;
    }
}
