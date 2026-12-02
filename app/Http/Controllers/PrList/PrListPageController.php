<?php

namespace App\Http\Controllers\PrList;

use App\Http\Controllers\Controller;
use App\Models\ProjectCustomer;
use Illuminate\Contracts\View\View;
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
