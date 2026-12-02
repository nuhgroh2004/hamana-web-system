<?php

namespace App\Http\Controllers\PrList;

use App\Http\Controllers\Controller;
use App\Models\ProjectCustomer;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PrListPageController extends Controller
{
    /**
     * Daftar customer yang punya PR List.
     */
    public function index(): View
    {
        return view('pc-dan-logistic.pr-list.index', [
            'customers' => ProjectCustomer::with('type.project')->latest()->get(),
        ]);
    }

    /**
     * PR List hasil generate milik satu customer.
     */
    public function customer(ProjectCustomer $customer): View
    {
        return view('pc-dan-logistic.pr-list.customer', [
            'customer' => $customer,
        ]);
    }

    public function fabrikasi(Request $request): View
    {
        return $this->sheet($request, 'part-fabrikasi');
    }

    public function comonPart(Request $request): View
    {
        return $this->sheet($request, 'comon-part');
    }

    public function material(Request $request): View
    {
        return $this->sheet($request, 'material');
    }

    public function painting(Request $request): View
    {
        return $this->sheet($request, 'painting');
    }

    public function saveSheet(ProjectCustomer $customer, Request $request): JsonResponse
    {
        abort_unless(
            $request->user()?->canAccess('pr-list-fabrikasi-edit'),
            403,
            'Anda hanya dapat melihat PR List.',
        );

        $data = $request->validate([
            'pr_sheet' => ['required', 'array', 'max:3'],
            'pr_sheet.*' => ['array', 'max:5000'],
            'pr_sheet.*.*' => ['array', 'max:30'],
            'pr_sheet.*.*.*' => ['nullable', 'string', 'max:2000'],
        ]);

        $customer->pr_sheet = $data['pr_sheet'];
        $customer->save();

        return response()->json(['saved_at' => now()->toIso8601String()]);
    }

    /**
     * Sheet PR satu customer. Customer lewat query agar tombol kembali tetap benar.
     */
    private function sheet(Request $request, string $view): View
    {
        return view('pc-dan-logistic.pr-list.'.$view, [
            'customer' => ProjectCustomer::find($request->integer('customer')),
        ]);
    }
}
