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
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
