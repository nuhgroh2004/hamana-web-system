<?php

namespace Database\Seeders;

use App\Models\EmployeeLevel;
use Illuminate\Database\Seeder;

class TingkatSeeder extends Seeder
{
    /**
     * Seed master tingkat (6D, lalu 6C-5 sampai 2A-1).
     */
    public function run(): void
    {
        $data = ['6D'];

        foreach (range(6, 2) as $tingkat) {
            foreach (['C', 'B', 'A'] as $sub) {
                foreach (range(5, 1) as $urut) {
                    $data[] = $tingkat.$sub.'-'.$urut;
                }
            }
        }

        foreach ($data as $nama) {
            EmployeeLevel::updateOrCreate(['nama' => $nama]);
        }
    }
}
