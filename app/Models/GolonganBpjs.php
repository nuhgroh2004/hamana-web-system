<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GolonganBpjs extends Model
{
    protected $table = 'golongan_bpjs';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'kode',
        'nama',
        'jkk',
        'jkm',
        'jht',
        'jp',
        'reg',
        'keterangan',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'jkk' => 'bool',
        'jkm' => 'bool',
        'jht' => 'bool',
        'jp' => 'bool',
        'reg' => 'bool',
    ];
}
