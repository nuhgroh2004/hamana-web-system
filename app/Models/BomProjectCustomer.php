<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BomProjectCustomer extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'bom_project_type_id',
        'nama',
        'deskripsi',
        'sheet',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'sheet' => 'array',
    ];

    public function type(): BelongsTo
    {
        return $this->belongsTo(BomProjectType::class, 'bom_project_type_id');
    }
}
