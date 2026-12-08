<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AttendanceRecapMonth extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'periode',
        'payload',
        'synced_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'synced_at' => 'datetime',
        ];
    }
}
