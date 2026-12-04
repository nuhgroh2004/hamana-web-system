<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectCustomer extends Model
{
    /** @var array<string, string> */
    public const PR_STATUSES = [
        'belum' => 'Belum di input ke Sage',
        'sudah' => 'Sudah di input ke Sage',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'pr_status' => 'belum',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'project_type_id',
        'nama',
        'deskripsi',
        'sheet',
        'pr_sheet',
        'pr_status',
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
