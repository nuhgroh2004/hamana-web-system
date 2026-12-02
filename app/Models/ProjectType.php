<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProjectType extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'project_id',
        'nama',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    public function customers(): HasMany
    {
        return $this->hasMany(ProjectCustomer::class);
    }
}
