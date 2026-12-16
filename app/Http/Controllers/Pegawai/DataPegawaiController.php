<?php

namespace App\Http\Controllers\Pegawai;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Services\Pegawai\CreatePegawaiService;
use App\Services\Pegawai\DeletePegawaiService;
use App\Services\Pegawai\ExportPegawaiService;
use App\Services\Pegawai\GetDaftarPegawaiService;
use App\Services\Pegawai\ImportPegawaiService;
use App\Services\Pegawai\UpdatePegawaiService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DataPegawaiController extends Controller
{
    public function index(Request $request, GetDaftarPegawaiService $getDaftarPegawai)
    {
        return response()->json($getDaftarPegawai->handle([
            'search' => $request->query('search'),
            'status' => $request->query('status', 'all'),
            'page' => $request->query('page', 1),
            'per_page' => $request->query('per_page', 10),
        ]));
    }

    public function store(Request $request, CreatePegawaiService $createPegawai)
    {
        $data = $request->validate([
            'nik' => ['required', 'string', 'max:30', 'unique:employees,nik'],
            'nama' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('employee_profiles', 'email')],
            'tanggal_lahir' => ['nullable', 'date', 'before:today'],
            'jabatan' => ['nullable', 'string', 'max:255'],
            'divisi' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'string', 'in:Aktif,Tidak Aktif'],
        ]);

        return response()->json([
            'pegawai' => $this->payload($createPegawai->handle($data)),
        ], 201);
    }

    public function update(
        Request $request,
        Employee $employee,
        UpdatePegawaiService $updatePegawai,
    ) {
        $profile = $employee->profile;
        $emailRules = ['nullable', 'email', 'max:255'];

        if ($profile !== null) {
            $emailRules[] = Rule::unique('employee_profiles', 'email')->ignore($profile->id);
        } else {
            $emailRules[] = Rule::unique('employee_profiles', 'email');
        }

        $data = $request->validate([
            'nik' => [
                'required',
                'string',
                'max:30',
                Rule::unique('employees', 'nik')->ignore($employee->id),
            ],
            'nama' => ['required', 'string', 'max:255'],
            'email' => $emailRules,
            'tanggal_lahir' => ['nullable', 'date', 'before:today'],
            'password' => ['nullable', 'string', 'min:6'],
            'jabatan' => ['nullable', 'string', 'max:255'],
            'divisi' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'string', 'in:Aktif,Tidak Aktif'],
        ]);

        return response()->json([
            'pegawai' => $this->payload($updatePegawai->handle($employee, $data)),
        ]);
    }

    public function destroy(Employee $employee, DeletePegawaiService $deletePegawai)
    {
        $deletePegawai->handle($employee);

        return response()->noContent();
    }

    public function import(Request $request, ImportPegawaiService $importPegawai)
    {
        $request->validate([
            'file' => ['required', 'file', 'extensions:xlsx,csv,txt', 'max:10240'],
        ]);

        return response()->json([
            'hasil' => $importPegawai->handle($request->file('file'), ! $request->boolean('preview')),
        ]);
    }

    public function export(Request $request, ExportPegawaiService $exportPegawai)
    {
        $path = $exportPegawai->handle([
            'search' => $request->query('search'),
            'status' => $request->query('status', 'all'),
        ]);

        return response()
            ->download($path, 'data-pegawai-'.now()->format('Ymd-His').'.xlsx', [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])
            ->deleteFileAfterSend(true);
    }

    public function template(ExportPegawaiService $exportPegawai)
    {
        $path = $exportPegawai->template();

        return response()
            ->download($path, 'template-import-data-pegawai.xlsx', [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])
            ->deleteFileAfterSend(true);
    }

    /**
     * Build the employee JSON payload.
     */
    private function payload(Employee $employee): array
    {
        return [
            'id' => $employee->id,
            'nik' => $employee->nik,
            'nama' => $employee->nama,
            'email' => $employee->profile?->email,
            'tanggal_lahir' => $employee->profile?->tanggal_lahir?->format('Y-m-d'),
            'jabatan' => $employee->jabatan,
            'divisi' => $employee->divisi,
            'aktif' => $employee->isAktif(),
            'status' => $employee->status_pegawai,
        ];
    }
}
