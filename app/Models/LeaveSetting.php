<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LeaveSetting extends Model
{
    /**
     * Nilai bawaan aturan cuti.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'wait_months' => 12,
        'first_quota' => 10,
        'first_valid_months' => 18,
        'year_quota' => 8,
        'year_valid_months' => 12,
        'year_extension_months' => 6,
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'wait_months',
        'first_quota',
        'first_valid_months',
        'year_quota',
        'year_valid_months',
        'year_extension_months',
        'effective_date',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'wait_months' => 'integer',
            'first_quota' => 'float',
            'first_valid_months' => 'integer',
            'year_quota' => 'float',
            'year_valid_months' => 'integer',
            'year_extension_months' => 'integer',
            'effective_date' => 'date',
        ];
    }
}
