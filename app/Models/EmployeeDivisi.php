<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmployeeDivisi extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'departement_id',
        'nama',
    ];
}
