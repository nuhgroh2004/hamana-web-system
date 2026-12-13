<?php

namespace App\Services\Payroll;

use App\Models\LainLain;

class CreateLainLainService
{
    public function __construct(private HitungKompensasiPkwtService $hitungPkwt) {}

    /**
     * Simpan tunjangan lain-lain untuk satu karyawan dan periode. Bila sudah
     * ada, data periode tersebut diperbarui.
     */
    public function handle(array $data): LainLain
    {
        if (($data['kom_mode'] ?? 'kompensasi') === 'pkwt') {
            $data['kompensasi'] = $this->hitungPkwt->handle($data['employee_id'], (int) $data['kom_bulan']);
            $data['ket_kompensasi'] = 'kompensasi pkwt';
        }

        unset($data['kom_mode'], $data['kom_bulan']);

        return LainLain::query()->updateOrCreate(
            [
                'employee_id' => $data['employee_id'],
                'bulan' => $data['bulan'],
                'tahun' => $data['tahun'],
            ],
            $data,
        );
    }
}
