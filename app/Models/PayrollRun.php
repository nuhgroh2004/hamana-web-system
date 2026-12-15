<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PayrollRun extends Model
{
    protected $fillable = [
        'bulan',
        'tahun',
        'tanggal_awal',
        'tanggal_akhir',
        'status',
        'generated_by',
        'bpjs_settings',
        'generated_at',
        'saved_at',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_awal' => 'date:Y-m-d',
            'tanggal_akhir' => 'date:Y-m-d',
            'generated_at' => 'datetime',
            'saved_at' => 'datetime',
            'bpjs_settings' => 'array',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(PayrollRunItem::class);
    }

    public function generator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'generated_by');
    }
}
