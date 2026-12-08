<?php

namespace App\Http\Controllers\Profile;

use App\Http\Controllers\Controller;
use App\Models\EmployeeDocument;
use App\Services\Employee\AuthorizeEmployeeAccessService;
use App\Services\Employee\ResolveEmployeeService;
use App\Services\Profile\DeleteDokumenService;
use App\Services\Profile\GetDokumenFileService;
use App\Services\Profile\GetDokumenService;
use App\Services\Profile\SaveNomorDokumenService;
use App\Services\Profile\UploadDokumenService;
use Illuminate\Http\Request;

class KelolaFileController extends Controller
{
    public function index(
        Request $request,
        ResolveEmployeeService $resolveEmployee,
        GetDokumenService $getDokumen,
    ) {
        $employee = $resolveEmployee->handle($request->user(), $request->query('nik'));

        return response()->json($getDokumen->handle($employee));
    }

    public function store(
        Request $request,
        ResolveEmployeeService $resolveEmployee,
        UploadDokumenService $uploadDokumen,
    ) {
        $employee = $resolveEmployee->handle($request->user(), $request->query('nik'));

        $data = $request->validate([
            'kategori' => ['required', 'string', 'in:KK,KTP,NPWP,LAIN'],
            'judul' => ['nullable', 'string', 'max:120'],
            'nomor' => ['nullable', 'string', 'max:50'],
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ]);

        $document = $uploadDokumen->handle(
            $employee,
            $request->file('file'),
            $data['kategori'],
            $data['judul'] ?? null,
            $data['nomor'] ?? null,
        );

        return response()->json(['dokumen' => $document], 201);
    }

    public function destroy(
        Request $request,
        EmployeeDocument $document,
        ResolveEmployeeService $resolveEmployee,
        DeleteDokumenService $deleteDokumen,
    ) {
        $employee = $resolveEmployee->handle($request->user(), $request->query('nik'));

        $deleteDokumen->handle($employee, $document);

        return response()->noContent();
    }

    public function saveNumbers(
        Request $request,
        ResolveEmployeeService $resolveEmployee,
        SaveNomorDokumenService $saveNomorDokumen,
    ) {
        $employee = $resolveEmployee->handle($request->user(), $request->query('nik'));

        $data = $request->validate([
            'nomor' => ['required', 'array'],
            'nomor.KK' => ['nullable', 'string', 'max:50'],
            'nomor.KTP' => ['nullable', 'string', 'max:50'],
            'nomor.NPWP' => ['nullable', 'string', 'max:50'],
        ]);

        return response()->json([
            'nomor' => $saveNomorDokumen->handle($employee, $data['nomor']),
        ]);
    }

    public function show(
        Request $request,
        EmployeeDocument $document,
        AuthorizeEmployeeAccessService $authorizeEmployeeAccess,
        GetDokumenFileService $getDokumenFile,
    ) {
        $authorizeEmployeeAccess->handle($request->user(), $document->employee);

        $file = $getDokumenFile->handle($document->employee, $document);

        return response()->file($file['path'], ['Content-Type' => $file['mime']]);
    }
}
