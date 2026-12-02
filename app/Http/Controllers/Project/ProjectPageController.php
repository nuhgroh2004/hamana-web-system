<?php

namespace App\Http\Controllers\Project;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\ProjectCustomer;
use App\Models\ProjectType;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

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

    /**
     * Satuan (STOCKUNIT) untuk kolom C BOM Part Fabrikasi, dibaca dari Sage 300.
     * Sage hanya di-SELECT, tidak pernah ditulis.
     */
    public function stockUnits(Request $request): JsonResponse
    {
        $data = $request->validate([
            'items' => ['required', 'array', 'max:5000'],
            'items.*' => ['nullable', 'string', 'max:100'],
        ]);

        $items = [];

        foreach ($data['items'] as $item) {
            $key = mb_strtoupper(trim((string) $item));

            if ($key !== '') {
                $items[$key] = true;
            }
        }

        $items = array_keys($items);
        $start = microtime(true);
        $units = [];
        $names = [];

        try {
            // 1000 parameter per query, aman di bawah batas SQL Server.
            foreach (array_chunk($items, 1000) as $chunk) {
                $rows = DB::connection('sage')
                    ->table('ICITEM')
                    ->select('FMTITEMNO', 'STOCKUNIT', 'DESC')
                    ->whereIn('FMTITEMNO', $chunk)
                    ->get();

                foreach ($rows as $row) {
                    $key = mb_strtoupper(trim((string) $row->FMTITEMNO));

                    $units[$key] = trim((string) $row->STOCKUNIT);
                    $names[$key] = $this->sageText($row->DESC);
                }
            }
        } catch (Throwable $e) {
            Log::warning('Sage 300 gagal dibaca: '.$e->getMessage());

            return response()->json([
                'message' => 'Tidak bisa menghubungi Sage 300. Satuan tidak diubah.',
            ], 502);
        }

        Log::info('Sage 300 stock unit', [
            'items' => count($items),
            'matched' => count($units),
            'ms' => (int) round((microtime(true) - $start) * 1000),
        ]);

        return response()->json([
            'units' => (object) $units,
            'names' => (object) $names,
        ]);
    }

    // Sage 300 menyimpan teks sebagai Windows-1252 (mis. "ø"), JSON butuh UTF-8.
    private function sageText(mixed $value): string
    {
        $text = trim((string) $value);

        return mb_check_encoding($text, 'UTF-8')
            ? $text
            : mb_convert_encoding($text, 'UTF-8', 'Windows-1252');
    }

    private function ensureCustomer(Project $project, ProjectType $type, ProjectCustomer $customer): void
    {
        abort_unless((int) $type->project_id === (int) $project->id, 404);
        abort_unless((int) $customer->project_type_id === (int) $type->id, 404);
    }
}
