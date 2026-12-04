<?php

namespace App\Http\Controllers\PrList;

use App\Http\Controllers\Controller;
use App\Models\ProjectCustomer;
use App\Services\PrList\ExportPrSheetService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PrListPageController extends Controller
{
    /**
     * Daftar customer yang punya PR List.
     */
    public function index(): View
    {
        return view('pc-dan-logistic.pr-list.index', [
            'customers' => ProjectCustomer::with('type.project')->latest()->get(),
            'canEditStatus' => (bool) auth()->user()?->canAccess('pr-list-status-edit'),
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

    public function updateStatus(ProjectCustomer $customer, Request $request): JsonResponse
    {
        abort_unless(
            $request->user()?->canAccess('pr-list-status-edit'),
            403,
            'Anda tidak dapat mengubah status PR List.',
        );

        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(ProjectCustomer::PR_STATUSES))],
        ]);

        $customer->pr_status = $data['status'];
        $customer->save();

        return response()->json(['status' => $customer->pr_status]);
    }

    public function saveSheet(ProjectCustomer $customer, Request $request): JsonResponse
    {        abort_unless(
            $request->user()?->canAccess('pr-list-fabrikasi-edit'),
            403,
            'Anda hanya dapat melihat PR List.',
        );

        $customer->pr_sheet = $this->sheetPayload($request)['pr_sheet'];
        $customer->save();

        return response()->json(['saved_at' => now()->toIso8601String()]);
    }

    /**
     * Ekspor isi sheet yang sedang tampil ke XLSX sesuai template impor PR.
     */
    public function exportSheet(
        ProjectCustomer $customer,
        Request $request,
        ExportPrSheetService $export,
    ): BinaryFileResponse {
        $path = $export->handle($this->sheetPayload($request)['pr_sheet']);

        return response()
            ->download($path, 'PR-BOM-Part-Fabrikasi-'.(Str::slug($customer->nama) ?: $customer->id).'.xlsx')
            ->deleteFileAfterSend();
    }

    /**
     * @return array{pr_sheet: array<int, array<int, array<int, string|null>>>}
     */
    private function sheetPayload(Request $request): array
    {
        return $request->validate([
            'pr_sheet' => ['required', 'array', 'max:3'],
            'pr_sheet.*' => ['array', 'max:5000'],
            'pr_sheet.*.*' => ['array', 'max:30'],
            'pr_sheet.*.*.*' => ['nullable', 'string', 'max:2000'],
        ]);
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
