<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PengaturanBpjsTk extends Model
{
    protected $table = 'pengaturan_bpjs_tk';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'jkk',
        'jkm_c',
        'jht_c',
        'jht_e',
        'jp_c',
        'jp_e',
        'batas_upah',
        'bulan_mulai',
        'tahun_mulai',
    ];
}
