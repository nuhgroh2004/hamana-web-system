<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PayrollRunItem extends Model
{
    public const PREVIEW_EDITABLE_FIELDS = [
        'basic_salary' => 'basic_salary',
        'keahlian' => 'professional_allowance',
        'jabatan' => 'position_allowance',
        'eksternal_pr_allowance' => 'external_allowance',
        'transport' => 'transport',
        'performance' => 'performance',
        'lunch' => 'lunch',
        'overtime' => 'overtime',
        'add_job' => 'add_job',
        'rapel' => 'rapel',
        'thr' => 'thr',
        'bonus' => 'bonus',
        'project' => 'project',
        'kompensasi' => 'kompensasi',
        'others' => 'others',
        'jkk' => 'jkk',
        'jkm' => 'jkm',
        'jht' => 'jht',
        'jp' => 'jp',
        'reguler' => 'reguler',
        'jkk_c' => 'deduction_jkk_c',
        'jkm_c' => 'deduction_jkm_c',
        'jht_c' => 'deduction_jht_c',
        'jht_e' => 'deduction_jht_e',
        'jp_c' => 'deduction_jp_c',
        'jp_e' => 'deduction_jp_e',
        'reguler_c' => 'deduction_reguler_c',
        'reguler_e' => 'deduction_reguler_e',
        'dependent_1' => 'dependent_1',
        'dependent_2' => 'dependent_2',
        'dependent_3' => 'dependent_3',
        'overholiday' => 'overholiday',
        'pinjaman' => 'pinjaman',
        'simpanan_koperasi' => 'simpanan_koperasi',
        'adjustment_proporsional' => 'adjustment_proporsional',
        'adjustment_deduction' => 'adjustment_deduction',
    ];

    protected $fillable = [
        'payroll_run_id',
        'employee_id',
        'employee_name',
        'nik',
        'jabatan',
        'tingkat',
        'departemen',
        'tanggal_gabung',
        'tanggal_keluar',
        'telepon',
        'status_nikah',
        'grup_pajak',
        'grup_nikah',
        'npwp',
        'status_pajak',
        'norek',
        'jumlah_anak',
        'dependent_labels',
        'attendance_count',
        'meal_count',
        'transport_rate',
        'lunch_rate',
        'basic_salary',
        'professional_allowance',
        'position_allowance',
        'external_allowance',
        'adjustment_proporsional',
        'transport',
        'performance',
        'lunch',
        'overtime',
        'overtime_hours',
        'add_job',
        'rapel',
        'thr',
        'bonus',
        'project',
        'kompensasi',
        'others',
        'jkk',
        'jkm',
        'jht',
        'jp',
        'reguler',
        'deduction_jkk_c',
        'deduction_jkm_c',
        'deduction_jht_c',
        'deduction_jht_e',
        'deduction_jp_c',
        'deduction_jp_e',
        'deduction_reguler_c',
        'deduction_reguler_e',
        'dependent_1',
        'dependent_2',
        'dependent_3',
        'overholiday',
        'pinjaman',
        'pot_lain',
        'simpanan_koperasi',
        'adjustment_deduction',
        'adjustment_note',
        'fixed_allowances',
        'fixed_salary',
        'variable_allowances',
        'other_allowances',
        'benefits',
        'gross_salary',
        'deductions_bpjs_tk',
        'deductions_bpjs_kesehatan',
        'deductions_other',
        'total_deduction',
        'net_salary',
    ];

    protected function casts(): array
    {
        return [
            'dependent_labels' => 'array',
            'jumlah_anak' => 'integer',
        ];
    }

    public function run(): BelongsTo
    {
        return $this->belongsTo(PayrollRun::class, 'payroll_run_id');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
