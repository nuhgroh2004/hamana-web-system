<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Adjustment extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'employee_id',
        'bulan',
        'tahun',
        'proporsional',
        'deduction',
        'ket_proporsional',
        'ket_deduction',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'bulan' => 'integer',
            'tahun' => 'integer',
            'proporsional' => 'decimal:2',
            'deduction' => 'decimal:2',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
