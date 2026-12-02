<?php

namespace App\Http\Controllers\Project;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\ProjectCustomer;
use App\Models\ProjectType;
use Illuminate\Contracts\View\View;

class ProjectPageController extends Controller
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
    public function types(Project $project): View
    {
        return view('pc-dan-logistic.bom-to-pr-tempelate.bom-project-type', [
            'project' => $project,
        ]);
    }

    /**
     * Customers of one project type.
     */
    public function customers(Project $project, ProjectType $type): View
    {
        abort_unless((int) $type->project_id === (int) $project->id, 404);

        return view('pc-dan-logistic.bom-to-pr-tempelate.bom-project-type-customer', [
            'project' => $project,
            'type' => $type,
        ]);
    }

    /**
     * Daftar BOM yang tersedia untuk satu customer.
     */
    public function customer(Project $project, ProjectType $type, ProjectCustomer $customer): View
    {
        $this->ensureCustomer($project, $type, $customer);

        return view('pc-dan-logistic.bom-to-pr-tempelate.bom-customer-menu', [
            'project' => $project,
            'type' => $type,
            'customer' => $customer,
        ]);
    }

    /**
     * BOM Part Fabrikasi page of one type customer.
     */
    public function partFabrikasi(Project $project, ProjectType $type, ProjectCustomer $customer): View
    {
        $this->ensureCustomer($project, $type, $customer);

        return view('pc-dan-logistic.bom-to-pr-tempelate.bom-pr', [
            'project' => $project,
            'type' => $type,
            'customer' => $customer,
        ]);
    }

    /**
     * BOM Comon Part page (belum tersedia).
     */
    public function comonPart(Project $project, ProjectType $type, ProjectCustomer $customer): View
    {
        $this->ensureCustomer($project, $type, $customer);

        return view('pc-dan-logistic.bom-to-pr-tempelate.bom-comon-part', [
            'project' => $project,
            'type' => $type,
            'customer' => $customer,
        ]);
    }

    /**
     * BOM Material page (belum tersedia).
     */
    public function material(Project $project, ProjectType $type, ProjectCustomer $customer): View
    {
        $this->ensureCustomer($project, $type, $customer);

        return view('pc-dan-logistic.bom-to-pr-tempelate.bom-material', [
            'project' => $project,
            'type' => $type,
            'customer' => $customer,
        ]);
    }

    /**
     * BOM Painting page (belum tersedia).
     */
    public function painting(Project $project, ProjectType $type, ProjectCustomer $customer): View
    {
        $this->ensureCustomer($project, $type, $customer);

        return view('pc-dan-logistic.bom-to-pr-tempelate.bom-painting', [
            'project' => $project,
            'type' => $type,
            'customer' => $customer,
        ]);
    }

    private function ensureCustomer(Project $project, ProjectType $type, ProjectCustomer $customer): void
    {
        abort_unless((int) $type->project_id === (int) $project->id, 404);
        abort_unless((int) $customer->project_type_id === (int) $type->id, 404);
    }
}
