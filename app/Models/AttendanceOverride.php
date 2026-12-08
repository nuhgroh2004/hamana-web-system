<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AttendanceOverride extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'nik',
        'nama',
        'tanggal',
        'jenis',
        'jam_masuk',
        'jam_keluar',
        'jenis_dinas',
        'keterangan',
        'user_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
        ];
    }
}
