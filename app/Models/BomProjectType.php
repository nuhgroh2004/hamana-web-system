<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BomProjectType extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'bom_project_id',
        'nama',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(BomProject::class, 'bom_project_id');
    }

    public function customers(): HasMany
    {
        return $this->hasMany(BomProjectCustomer::class);
    }
}
