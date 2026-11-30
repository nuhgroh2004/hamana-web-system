<?php

namespace App\Http\Controllers\BomProject;

use App\Http\Controllers\Controller;
use App\Models\BomProject;
use App\Models\BomProjectType;
use Illuminate\Contracts\View\View;

class BomProjectPageController extends Controller
{
    /**
     * BOM project list.
     */
    public function index(): View
    {
        return view('pc-dan-logistic.bom-to-pr-tempelate.index');
    }

    /**
     * Types of one project.
     */
    public function types(BomProject $project): View
    {
        return view('pc-dan-logistic.bom-to-pr-tempelate.bom-project-type', [
            'project' => $project,
        ]);
    }

    /**
     * Customers of one project type.
     */
    public function customers(BomProject $project, BomProjectType $type): View
    {
        abort_unless((int) $type->bom_project_id === (int) $project->id, 404);

        return view('pc-dan-logistic.bom-to-pr-tempelate.bom-project-type-customer', [
            'project' => $project,
            'type' => $type,
        ]);
    }
}
