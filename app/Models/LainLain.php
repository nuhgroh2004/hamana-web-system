<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LainLain extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'employee_id',
        'bulan',
        'tahun',
        'project',
        'kompensasi',
        'others',
        'thr',
        'bonus',
        'ket_project',
        'ket_kompensasi',
        'ket_others',
        'ket_thr',
        'ket_bonus',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'bulan' => 'integer',
            'tahun' => 'integer',
            'project' => 'decimal:2',
            'kompensasi' => 'decimal:2',
            'others' => 'decimal:2',
            'thr' => 'decimal:2',
            'bonus' => 'decimal:2',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
