<?php

namespace App\Livewire;

use App\Models\Employee;
use App\Services\DataAdmin\GetDepartementService;
use App\Services\DataAdmin\GetDivisiService;
use App\Services\DataAdmin\GetJabatanOptionsService;
use App\Services\DataAdmin\GetTingkatOptionsService;
use App\Services\Pegawai\GetWizardStateService;
use Livewire\Component;

class TambahPegawai extends Component
{
    public ?int $employeeId = null;

    public function mount(): void
    {
        $employee = request()->query('employee');

        if (! is_numeric($employee)) {
            return;
        }

        $this->employeeId = (int) $employee;

        abort_unless(Employee::query()->whereKey($this->employeeId)->exists(), 404);
    }

    public function render()
    {
        $initialState = $this->employeeId
            ? app(GetWizardStateService::class)->handle(Employee::query()->findOrFail($this->employeeId))
            : null;

        $departementList = app(GetDepartementService::class)->handle([])['data'];
        $divisiMap = [];

        foreach ($departementList as $departement) {
            $divisiMap[$departement['nama']] = array_column(
                app(GetDivisiService::class)->handle(['departement_id' => $departement['id']])['data'],
                'nama',
            );
        }

        return view('hris.data-pegawai.tambah', [
            'employeeId' => $this->employeeId,
            'jabatans' => app(GetJabatanOptionsService::class)->handle(),
            'tingkatList' => app(GetTingkatOptionsService::class)->handle(),
            'initialState' => $initialState,
            'departemenList' => array_column($departementList, 'nama'),
            'divisiMap' => $divisiMap,
        ])->layout('components.layouts.app', [
            'title' => 'Tambah Karyawan',
            'active' => 'data-pegawai',
        ]);
    }
}
