<?php

namespace App\Http\Controllers\PrList;

use App\Http\Controllers\Controller;
use App\Models\ProjectCustomer;
use Illuminate\Contracts\View\View;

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
}
