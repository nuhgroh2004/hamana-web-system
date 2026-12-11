<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Lembur extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'employee_id',
        'tanggal',
        'jam_masuk',
        'jam_keluar',
        'tipe',
        'jam_kerja',
        'overtime',
        'normal',
        'cal_satulima',
        'cal_dua',
        'cal_tiga',
        'cal_empat',
        'overtime_total',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal' => 'date:Y-m-d',
            'jam_kerja' => 'float',
            'overtime' => 'float',
            'normal' => 'float',
            'cal_satulima' => 'float',
            'cal_dua' => 'float',
            'cal_tiga' => 'float',
            'cal_empat' => 'float',
            'overtime_total' => 'float',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
