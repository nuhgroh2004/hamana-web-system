<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BomProject extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'nama',
        'deskripsi',
    ];

    public function types(): HasMany
    {
        return $this->hasMany(BomProjectType::class);
    }
}
