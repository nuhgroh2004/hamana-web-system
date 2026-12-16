<?php

namespace Database\Seeders;

use App\Models\EmployeeJabatan;
use Illuminate\Database\Seeder;

class JabatanSeeder extends Seeder
{
    /**
     * Seed master jabatan.
     */
    public function run(): void
    {
        $data = [
            'Intern',
            'Driver',
            'Assistant General Manager',
            'General Manager',
            'Operator',
            'Officer',
            'Leader',
            'Head',
            'Foreman',
            'Supervisor',
            'Manager',
            'Direktur',
            'Direktur Utama',
        ];

        foreach ($data as $nama) {
            EmployeeJabatan::updateOrCreate(['nama' => $nama]);
        }
    }
}
