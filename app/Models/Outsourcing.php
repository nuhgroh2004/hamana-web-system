<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Outsourcing extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'no_ktp',
        'nama',
        'email',
        'no_telp',
        'departemen',
        'divisi',
        'status',
    ];
}
