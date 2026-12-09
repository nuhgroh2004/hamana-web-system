<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeaveGrant extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'employee_id',
        'tanggal',
        'jumlah',
        'berlaku_sampai',
        'catatan',
        'user_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'berlaku_sampai' => 'date',
            'jumlah' => 'float',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
