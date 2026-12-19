<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Intern extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'nim',
        'nama',
        'email',
        'no_telp',
        'departemen',
        'divisi',
        'status',
        'sekolah_universitas',
        'tanggal_gabung',
        'tanggal_keluar',
        'uang_saku',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_gabung' => 'date',
            'tanggal_keluar' => 'date',
            'uang_saku' => 'integer',
        ];
    }
}
