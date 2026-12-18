<?php

namespace Database\Seeders;

use App\Models\EmployeeAlasanResign;
use Illuminate\Database\Seeder;

class AlasanResignSeeder extends Seeder
{
    /**
     * Seed master alasan resign.
     */
    public function run(): void
    {
        $data = [
            'Pindah domisili',
            'Alasan keluarga',
            'Mendapat pekerjaan lain',
            'Alasan kesehatan',
            'Lainnya',
            'Masalah dengan user lain',
        ];

        foreach ($data as $nama) {
            EmployeeAlasanResign::updateOrCreate(['nama' => $nama]);
        }
    }
}
