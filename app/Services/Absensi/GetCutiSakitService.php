<?php

namespace App\Services\Absensi;

use App\Models\Employee;
use App\Models\LeaveRecord;
use App\Services\Cuti\LeaveQuotaService;
use Illuminate\Support\Collection;

class GetCutiSakitService
{
    public function __construct(private readonly LeaveQuotaService $quota) {}

    public function __invoke(): Collection
    {
        $setting = $this->quota->setting();

        return Employee::query()
            ->forDataPegawai()
            ->whereNotNull('nik')
            ->with([
                'profile:id,employee_id,departemen,tanggal_gabung',
                'leaveRecords' => fn ($query) => $query->orderByDesc('tanggal_mulai')->orderByDesc('id'),
                'leaveGrants',
            ])
            ->orderBy('nama')
            ->get(['id', 'nik', 'nama', 'jabatan', 'posisi'])
            ->map(fn (Employee $employee) => [
                'id' => $employee->id,
                'nik' => $employee->nik,
                'nama' => $employee->nama,
                'departemen' => $employee->profile?->departemen ?? '',
                'jabatan' => $employee->jabatan ?? '',
                'posisi' => $employee->posisi ?? '',
                'gabung' => $employee->profile?->tanggal_gabung?->toDateString(),
                'jatah' => $this->quota->ringkas($employee, $setting),
                'rec' => $employee->leaveRecords
                    ->map(fn (LeaveRecord $record) => $this->item($record))
                    ->values(),
            ]);
    }

    public function item(LeaveRecord $record): array
    {
        return [
            'id' => $record->id,
            't' => $record->jenis,
            'd1' => $record->tanggal_mulai->toDateString(),
            'd2' => $record->tanggal_selesai->toDateString(),
            'days' => (float) $record->hari,
            'jam' => $record->jam_mulai && $record->jam_selesai
                ? substr($record->jam_mulai, 0, 5).'–'.substr($record->jam_selesai, 0, 5)
                : '',
        ];
    }
}
