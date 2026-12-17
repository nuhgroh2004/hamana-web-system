<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BaganJabatan extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'parent_id',
        'nama',
        'urutan',
    ];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')
            ->orderBy('urutan')
            ->orderBy('id');
    }

    public function employees(): BelongsToMany
    {
        return $this->belongsToMany(Employee::class, 'bagan_jabatan_employees')
            ->withTimestamps()
            ->orderBy('employees.nama');
    }
}
