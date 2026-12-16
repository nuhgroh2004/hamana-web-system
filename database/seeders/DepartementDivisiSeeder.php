<?php

namespace Database\Seeders;

use App\Models\EmployeeDepartement;
use App\Models\EmployeeDivisi;
use Illuminate\Database\Seeder;

class DepartementDivisiSeeder extends Seeder
{
    /**
     * Seed master departement beserta divisinya.
     */
    public function run(): void
    {
        $data = [
            'Manufaktur' => [
                'Engineering', 'Exim', 'Inventory', 'Logistik', 'Master Data',
                'Production Control', 'Produksi', 'Purchasing', 'QA', 'QC',
            ],
            'Operasional' => [
                'Driver', 'FA', 'GA', 'HR', 'IT', 'Legal', 'Maintenance',
                'OB', 'TKA', 'Translator',
            ],
            'Business Development' => [
                'Marketing', 'Sales',
            ],
        ];

        foreach ($data as $namaDepartement => $divisis) {
            $departement = EmployeeDepartement::updateOrCreate(['nama' => $namaDepartement]);

            foreach ($divisis as $namaDivisi) {
                EmployeeDivisi::updateOrCreate([
                    'departement_id' => $departement->id,
                    'nama' => $namaDivisi,
                ]);
            }
        }
    }
}
