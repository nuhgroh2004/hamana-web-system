<?php

namespace App\Services\DataAdmin;

use App\Models\BaganJabatan;
use App\Models\Employee;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PlacePegawaiBaganJabatanService
{
    /**
     * Place an employee in a position, moving them from any previous position.
     */
    public function handle(BaganJabatan $jabatan, int $employeeId): void
    {
        if (! Employee::query()->forDataPegawai()->whereKey($employeeId)->exists()) {
            throw ValidationException::withMessages([
                'employee_id' => 'Pegawai tidak ditemukan pada data pegawai.',
            ]);
        }

        DB::transaction(function () use ($jabatan, $employeeId) {
            DB::table('bagan_jabatan_employees')->where('employee_id', $employeeId)->delete();
            $jabatan->employees()->attach($employeeId);
        });
    }
}
