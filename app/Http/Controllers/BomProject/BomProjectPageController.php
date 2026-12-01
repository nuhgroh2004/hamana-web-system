<?php

namespace App\Http\Controllers\BomProject;

use App\Http\Controllers\Controller;
use App\Models\BomProject;
use App\Models\BomProjectCustomer;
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

    /**
     * BOM-PR page of one type customer.
     */
    public function pr(BomProject $project, BomProjectType $type, BomProjectCustomer $customer): View
    {
        abort_unless((int) $type->bom_project_id === (int) $project->id, 404);
        abort_unless((int) $customer->bom_project_type_id === (int) $type->id, 404);

        return view('pc-dan-logistic.bom-to-pr-tempelate.bom-pr', [
            'project' => $project,
            'type' => $type,
            'customer' => $customer,
        ]);
    }
}
