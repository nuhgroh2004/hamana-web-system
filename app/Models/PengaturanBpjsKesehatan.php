<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PengaturanBpjsKesehatan extends Model
{
    protected $table = 'pengaturan_bpjs_kesehatan';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'reguler_c',
        'reguler_e',
        'dependent_1',
        'dependent_2',
        'dependent_3',
        'batas_upah',
        'bulan_mulai',
        'tahun_mulai',
    ];
}
