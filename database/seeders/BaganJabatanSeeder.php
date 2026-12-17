<?php

namespace Database\Seeders;

use App\Models\BaganJabatan;
use App\Models\Employee;
use Illuminate\Database\Seeder;

class BaganJabatanSeeder extends Seeder
{
    /**
     * Seed the position chart with current placements.
     */
    public function run(): void
    {
        $data = [
            'nama' => 'Presiden Direktur',
            'pegawai' => ['1225.13.01.01'],
            'anak' => [
                [
                    'nama' => 'General Menejer',
                    'pegawai' => ['1016.05.01.03'],
                    'anak' => [
                        [
                            'nama' => 'HR SVP',
                            'pegawai' => ['1026.29.01.04'],
                            'anak' => [
                                [
                                    'nama' => 'Leader IT',
                                    'pegawai' => ['0423.04.01.05'],
                                    'anak' => [
                                        ['nama' => 'Staff IT', 'pegawai' => ['0926.25.01.05'], 'anak' => []],
                                    ],
                                ],
                                [
                                    'nama' => 'Staff HR',
                                    'pegawai' => ['0723.12.02.05', '1225.12.02.05'],
                                    'anak' => [],
                                ],
                                [
                                    'nama' => 'Leader FA GA',
                                    'pegawai' => ['0717.01.01.05'],
                                    'anak' => [
                                        [
                                            'nama' => 'GA',
                                            'pegawai' => ['0117.01.01.05'],
                                            'anak' => [
                                                ['nama' => 'Driver', 'pegawai' => ['0926.27.01.06'], 'anak' => []],
                                                ['nama' => 'OB', 'pegawai' => ['0325.05.01.06'], 'anak' => []],
                                            ],
                                        ],
                                        [
                                            'nama' => 'Staff finance',
                                            'pegawai' => ['0426.06.02.05', '0426.07.02.05'],
                                            'anak' => [],
                                        ],
                                    ],
                                ],
                                [
                                    'nama' => 'Translator',
                                    'pegawai' => ['0825.08.02.05', '0926.26.01.05'],
                                    'anak' => [],
                                ],
                                [
                                    'nama' => 'Leader Maintenance',
                                    'pegawai' => ['0217.01.01.06'],
                                    'anak' => [
                                        [
                                            'nama' => 'Staff maintenance',
                                            'pegawai' => ['0726.20.01.05', '0919.11.01.06'],
                                            'anak' => [],
                                        ],
                                    ],
                                ],
                                [
                                    'nama' => 'Legal',
                                    'pegawai' => ['0225.02.02.05'],
                                    'anak' => [],
                                ],
                            ],
                        ],
                    ],
                ],
                [
                    'nama' => 'BOD Produksi',
                    'pegawai' => ['0316.02.01.05'],
                    'anak' => [],
                ],
            ],
        ];

        $seed = function (array $item, ?int $parentId, int $urutan) use (&$seed): void {
            $node = BaganJabatan::updateOrCreate(
                ['parent_id' => $parentId, 'nama' => $item['nama']],
                ['urutan' => $urutan],
            );

            $node->employees()->sync(
                Employee::query()->whereIn('nik', $item['pegawai'])->pluck('id')->all(),
            );

            foreach ($item['anak'] as $index => $anak) {
                $seed($anak, $node->id, $index + 1);
            }
        };

        $seed($data, null, 0);
    }
}
