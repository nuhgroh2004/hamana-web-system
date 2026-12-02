<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Project extends Model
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
        return $this->hasMany(ProjectType::class);
    }
}
