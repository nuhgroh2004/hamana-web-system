<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectCustomer extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'project_type_id',
        'nama',
        'deskripsi',
        'sheet',
        'pr_sheet',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'sheet' => 'array',
        'pr_sheet' => 'array',
    ];

    public function type(): BelongsTo
    {
        return $this->belongsTo(ProjectType::class, 'project_type_id');
    }
}
