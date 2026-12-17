<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeePayroll extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'employee_id',
        'gaji_pokok',
        'tunjangan_profesional',
        'tunjangan_jabatan',
        'tunjangan_external',
        'add_job',
        'transport_per_hari',
        'makan_per_hari',
        'performance',
        'simpanan_koperasi',
        'golongan_bpjs',
        'dependent_1',
        'dependent_2',
        'dependent_3',
        'dependent_1_aktif',
        'dependent_2_aktif',
        'dependent_3_aktif',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'gaji_pokok' => 'float',
            'tunjangan_profesional' => 'float',
            'tunjangan_jabatan' => 'float',
            'tunjangan_external' => 'float',
            'add_job' => 'float',
            'transport_per_hari' => 'float',
            'makan_per_hari' => 'float',
            'performance' => 'float',
            'simpanan_koperasi' => 'float',
            'dependent_1_aktif' => 'boolean',
            'dependent_2_aktif' => 'boolean',
            'dependent_3_aktif' => 'boolean',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
